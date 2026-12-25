# E-Factor Central Messaging — Build 01 Integration & Stabilization Report

Date: 2026-09-21  
Scope: Central Messaging Build 01 plus the additive HRMS transition adapter  
Target: CodeIgniter 4, PHP 7.4.33, MySQL, vanilla JavaScript

## Outcome

Build 01 is locally ready for authenticated manual HRMS testing against the central API and `messaging_db`. A disposable test using the real local Factor identities `177` and `240` created one brand-scoped direct conversation, created both memberships, accepted the pending membership, persisted a text message, returned it through authorized history, explicitly marked it read, rejected a cross-brand read, and removed every test row. The legacy `hrms_message_*` counts were unchanged.

The central controller, model, and services have no runtime reference to `HRMSMessageModel`, `HRMSMessagesApiController`, or an `hrms_message_*` table. The old HRMS backend remains present for rollback.

## Files created

- `app/Services/HRMS/Messaging/HrmsMessagingDirectoryPublisher.php` — HRMS-owned transition adapter that publishes Factor-linked, login-enabled HRMS users as display profiles. It validates every ID against active Factor users before publishing.
- `tests/messaging/audit_build01.php` — read-only DB group, schema, unique-index, controller-method, and model-method audit.
- `tests/messaging/audit_identity_sources.php` — read-only evidence for Factor users 177 and 240 across Factor, HRMS, ERP membership, and the Messaging directory.
- `tests/messaging/run_build01_integration.php` — opt-in disposable 177 → 240 lifecycle test with guaranteed scoped cleanup and legacy-table count comparison.
- `docs/messaging/MESSAGING_BUILD01_INTEGRATION_STABILIZATION_REPORT.md` — this report.

## Files modified

- `app/Config/Database.php` — added the authoritative CodeIgniter `messaging_db` connection group and `MESSAGING_DB_*` environment mapping.
- `app/Config/Routes.php` — explicitly loads the central Messaging route file; this no longer depends only on route auto-discovery.
- `app/Config/Messaging/Database.php` — both native mysqli and CI callers now consume the named `messaging_db` group rather than rebuilding a second credential configuration.
- `app/Config/Messaging/Routes.php` — added a duplicate-load guard, POST init, and resource-style API aliases while retaining all existing successful HRMS-facing routes.
- `app/Controllers/Messaging/MessagingBaseController.php` — unresolved canonical identity now returns `401` instead of treating authentication failure as an authorization failure.
- `API/V1/Messaging/MessagingApiController.php` — authorizes conversation membership before accepting uploads, returns `404`/`403` appropriately, uses `422` for file validation, returns generic unexpected errors, and cleans uploaded files when persistence fails.
- `app/Models/Messaging/MessageModel.php` — checks transaction start/commit, checks attachment and conversation-state writes, fails with generic client messages, and resolves direct-conversation insert races through the unique brand/direct key.
- `app/Services/Messaging/MessagingDirectoryService.php` — added transactional bulk profile publication for authorized host adapters.
- `app/Services/Messaging/MessagingStorageService.php` — added containment-checked removal of a single failed upload.
- `Messaging_Assets/js/messaging-client.js` — added module-neutral Factor-directory search.
- `Messaging_Assets/js/messaging-realtime.js` — removed stale HRMS-specific ACK/event identifiers from the shared client; protocol v1 and the temporary HRMS compatibility alias remain.
- `app/Views/Hrms/pages/messages.php` — publishes eligible HRMS coworkers through the HRMS adapter after binding the authenticated Factor identity; all message persistence remains central.

## Problems found and fixes

| Problem | Fix |
|---|---|
| No actual CodeIgniter `messaging_db` group existed. | Added the group and made the central connector use it exclusively. |
| Messaging routes worked through local auto-discovery but were not explicitly bootstrapped. | Added guarded explicit loading from `app/Config/Routes.php`. |
| Factor user 240 was valid and linked to an active brand-1 HRMS employee, but was absent from the central directory. | Added the HRMS host publisher; it publishes only real, active, login-enabled Factor IDs. |
| A direct-conversation race could lose the unique insert and return a false failure. | On an insert race, rollback and resolve the winning brand/direct-key row. |
| Send transactions did not check all writes or commit success. | Required successful message, attachment, conversation metadata, unread/read-state writes and commit. |
| Uploads occurred before conversation authorization and could be orphaned after a failure. | Membership/send authorization now happens first, and failed uploads are deleted through a contained storage operation. |
| Unexpected send exceptions could be returned to the browser. | Internal details are logged; production JSON is generic. |
| Shared realtime event IDs still used an HRMS prefix. | Replaced it with module-neutral `msg_`; wire protocol fields are unchanged. |
| The documented resource-style routes were absent. | Added aliases without removing the established HRMS client routes or changing response shapes. |

## Final routes

All routes are under `/api/v1/messaging` and resolve to `Api\V1\Messaging\MessagingApiController`.

Core/resource routes:

- `GET /health`
- `GET|POST /init`
- `GET /users/search`
- `GET /conversations`
- `POST /conversations/direct`
- `GET /conversations/{id}`
- `GET /conversations/{id}/messages`
- `POST /messages/send`
- `POST /conversations/{id}/read`

Existing compatible routes retained:

- `GET /threads`, `GET /thread/{id}`
- `POST /start-direct`, `POST /start-group`
- `POST /thread/{id}/accept`, `POST /thread/{id}/decline`
- `GET /group/{id}/members`
- `POST /send`, `POST /mark-read`, `POST /thread/{id}/read`
- `POST /{messageId}/edit`, `POST /{messageId}/delete`, `POST /{messageId}/reaction`
- `POST /thread/{id}/flags`
- `POST /group/{id}/rename`, `/members/add`, `/members/remove`, `/leave`
- `GET /search`, `GET /thread/{id}/search`, `GET /attachment/{id}`

`php spark routes` registered 31 central Messaging routes.

## Database contract

Actual group used: `messaging_db`  
Actual connected schema: `messaging_db`

Runtime tables referenced:

- `msg_directory_profiles`
- `msg_conversations`
- `msg_conversation_members`
- `msg_messages`
- `msg_message_attachments`
- `msg_message_reactions`

The imported local schema does not contain `msg_invitations`. Build 01 currently and consistently represents conversation invitations through `msg_conversation_members.status = 'pending'`; `InvitationModel` is only a semantic facade and does not query a missing table. No database schema change was needed or executed.

The database has a unique `(brand_id, direct_key)` index. Direct keys are generated as `min(factor_user_id):max(factor_user_id)`, so `177:240` is deterministic inside brand 1.

No cross-database foreign keys were added. No old HRMS messages were migrated.

## Identity and authorization

- Canonical user identity is only `factor_db2.users.id`, persisted as `factor_user_id`.
- The HRMS shell resolves its authenticated Factor ID and brand, then calls `MessagingIdentityService::bindTrustedContext()` server-side.
- The central API reads the server session binding. It does not accept a browser-supplied sender as authority.
- `send()` reads `thread_id`, body, reply ID, and attachments; the sender always comes from the bound session actor.
- The HRMS directory publisher validates HRMS-linked IDs against active, non-deleted, login-enabled Factor accounts before caching display metadata.
- Every conversation/member/message query is scoped by both `brand_id` and `factor_user_id` membership.
- Unknown or out-of-brand conversation history is denied.

## Persistence and realtime

The flow remains persistence-first:

1. Resolve the authenticated Factor actor and brand.
2. Verify conversation membership/send authority.
3. Persist message, attachment metadata, conversation metadata, unread state, and sender read state in one transaction.
4. Commit.
5. Return the persisted message ID and recipient Factor IDs.
6. The client publishes protocol-v1 `chat/message.send` to `ws://efactor.tech:33060`.

The shared realtime client preserves connect/reconnect, `system/register`, `system/registered`, ACK correlation, message-ID dedupe, and reconnect REST reconciliation. The HRMS UI renders bodies only for known REST-authorized conversations; unknown conversation IDs trigger an authorized thread-list reconciliation.

## Verification results

- PHP lint: **PASS**, 25 Central Messaging/adapter PHP files; 0 failures.
- PHP 7.4 forbidden-syntax/function scan: **PASS** for the central Messaging and new adapter files.
- Exact PHP 7.4.33 execution: **NOT RUN**; local CLI is PHP 8.2.31.
- Shared JavaScript syntax: **PASS** for `messaging-client.js`, `messaging-realtime.js`, and `messaging-ui.js`.
- Route registration: **PASS**, 31 routes.
- Route/controller/model method audit: **PASS**.
- DB connection and schema audit: **PASS**, 73 checks, 0 failures.
- Disposable real-identity integration: **PASS**, 14 checks, 0 failures.
- Factor IDs 177 and 240: **PASS**, both exist and are active locally.
- Direct conversation dedupe: **PASS**, exactly one `177:240` row during the fixture.
- Brand isolation: **PASS**, wrong-brand history returned no messages.
- Explicit read: **PASS**, `last_read_message_id` updated only through `markThreadRead()`.
- Cleanup: **PASS**, central fixture rows and publisher-added directory rows removed.
- Legacy HRMS persistence isolation: **PASS**, all present `hrms_message_*` table counts matched before/after.
- Authenticated browser/WebSocket server acceptance: **NOT RUN** in this automated pass.

## Remaining manual/server items

1. Configure production `MESSAGING_DB_HOST`, `MESSAGING_DB_PORT`, `MESSAGING_DB_DATABASE`, `MESSAGING_DB_USERNAME`, `MESSAGING_DB_PASSWORD`, `MESSAGING_DB_CHARSET`, and `MESSAGING_DB_COLLATION`. Do not rely on local development credentials.
2. Configure a writable, private `MESSAGING_STORAGE_ROOT` if attachments will be tested.
3. The external WebSocket server still has the documented weak registration/broad-fanout limitation. Application containment is present, but this is not transport-level privacy.
4. Each future host module (PMS/CRM/etc.) must provide its own authorized directory publisher or synchronization job. The central backend must not query that module's database.
5. A dedicated `msg_invitations` audit table can be considered later if invitation-event history is required; it is not necessary for the working Build 01 pending-membership flow.

## Manual QA steps

1. Deploy every created/modified file listed above.
2. Set the production `MESSAGING_DB_*` values and confirm `/api/v1/messaging/health` returns the `messaging_db` service response.
3. Sign in as Factor user 177 and open HRMS Messages. This binds actor 177/brand 1 and publishes eligible HRMS Factor-linked coworkers, including 240.
4. Call or use UI search against `GET /api/v1/messaging/users/search?q=240`; confirm user 240 is returned.
5. Start the direct conversation with `POST /api/v1/messaging/conversations/direct` and `target_factor_user_id=240`.
6. Repeat the request and confirm the same conversation ID is returned.
7. Sign in as Factor user 240, open HRMS Messages, and accept the pending conversation.
8. As 177, send text through `POST /api/v1/messaging/messages/send`. Do not send a sender ID; confirm the response sender is 177.
9. As 240, load `/api/v1/messaging/conversations/{id}/messages`; confirm the persisted message is present after reload.
10. Confirm history GET does not clear unread state. Then call `POST /api/v1/messaging/conversations/{id}/read` with a valid message ID and confirm unread becomes zero.
11. Confirm a different brand/session cannot load the conversation.
12. Confirm protocol-v1 live delivery and reconnect reconciliation in browser DevTools, while remembering that REST/DB remains authoritative.

