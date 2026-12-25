# HRMS Messages V2 Core Report

**Date:** 2026-09-18  
**Scope:** Core UX completion (read-state, reply/edit/delete, reactions, search, pagination, pin/mute/archive, group management)  
**Not in scope:** WebSocket server changes, presence, typing, WSS, token auth, `messaging_db`  

---

## Final architecture (unchanged)

```text
REST / hrms_db     = persistence + authorization + history
WebSocket v1       = live sync (direct render for known threads)
Polling            = fallback / reconciliation
Identity           = factor_user_id only
```

**WebSocket routing/authentication remains temporary infrastructure** — HRMS only soft-filters by known/authorized threads in the UI.

---

## 1. Schema changes (additive)

SQL: `writable/sql/hrms_messages_v2_core_additive.sql` (applied on local `hrms_db`)

| Change | Detail |
|--------|--------|
| `hrms_messages.reply_to_message_id` | bigint unsigned NULL + index |
| `hrms_messages.edited_at` | datetime NULL |
| `hrms_messages.deleted_by_factor_user_id` | bigint unsigned NULL |
| `hrms_message_thread_members.is_pinned` | tinyint(1) default 0 (`is_muted` / `is_archived` already existed) |
| `hrms_message_reactions` | new table; UNIQUE `(message_id, factor_user_id, reaction)` |

No DROP/rebuild of the four core messaging tables. Existing rows preserved.

---

## 2. Changed files

| File | Role |
|------|------|
| `writable/sql/hrms_messages_v2_core_additive.sql` | Additive migration |
| `app/Models/HRMS/HRMSMessageModel.php` | V2 domain methods |
| `API/V1/HRMS/HRMSMessagesApiController.php` | New/updated endpoints |
| `app/Config/HRMS_Routes.php` | Route registration (public + api/v1 aliases) |
| `HRMS_Assets/js/hrms-messaging-realtime.js` | ACK correlation, mutations |
| `app/Views/Hrms/pages/messages.php` | Core UX wiring |
| `docs/hrms/HRMS_MESSAGES_V2_CORE_REPORT.md` | This report |

---

## 3. Read-state redesign

| Before | After |
|--------|--------|
| `getMessages()` called `markThreadRead()` | **Removed** — GET is read-only |
| `GET /thread/{id}` also marked read | **Removed** |

**Mutation only via:**

```text
POST /hrms/messages/mark-read
POST /hrms/messages/thread/{id}/read
```

Payload: `last_read_message_id` (validated: membership + message belongs to thread).

**Client marks read when:**

- Conversation actively open **and** `document.visibilityState === 'visible'`
- After openThread (if visible)
- On visibility restore
- After live `message.new` on the **active** visible thread

**Does not mark read when:**

- Another thread is open
- Tab/page is hidden
- Message is for a non-active thread (unread/preview only)

---

## 4. Message status model

```text
pending   → optional optimistic (not required)
saved     → REST send success
published → matching system/ack for this session’s outbound message_id
delivered → reserved (if message.delivered arrives later)
read      → member last_read_* (not from published ACK)
failed    → REST send failure (no WS publish)
```

`published` is **never** treated as `read` or `delivered`.

---

## 5. ACK correlation

Live server assigns its own `for_event_id` (`chat_...`).

Client tracks:

```text
pendingAckMessageIds[messageId] = true  // set on publish
outboundEvents[event_id] = {...}        // if client event_id sent
```

On `system/ack`:

- Apply **only** if `message_id` is in `pendingAckMessageIds` (or matching outbound event)
- Otherwise **`ack_ignored`** — foreign ACKs do not update UI

---

## 6. Reply / edit / delete

| Feature | Persistence | API | Realtime |
|---------|-------------|-----|----------|
| Reply | `reply_to_message_id` | send + `reply_to_message_id` | publish includes reply meta |
| Edit (own text) | `body`, `edited_at` | `POST /messages/{id}/edit` | `message.updated` if server emits |
| Soft delete (sender) | `is_deleted`, `deleted_at`, `deleted_by_factor_user_id` | `POST /messages/{id}/delete` | `message.deleted` if emitted |

UI: quote preview; “Edited”; “This message was deleted”.  
Rejects editing/deleting others’ messages server-side.

**Delete for me** (per-user hide) not implemented — only sender soft-delete.

---

## 7. Reaction model

Table `hrms_message_reactions` — Factor user + reaction string.

Allowed: 👍 ❤️ 😂 🎉 😮  

API: `POST /messages/{id}/reaction` (toggle).  
Aggregated on message payload as `reactions[]`.

---

## 8. Search

| Scope | Endpoint |
|-------|----------|
| Conversations | `GET /hrms/messages/search?q=` (membership-scoped) |
| Inside thread | `GET /hrms/messages/thread/{id}/search?q=` |

Server-side LIKE queries; no client-side full corpus scan.

---

## 9. Pagination

`GET /thread/{id}?limit=50&before_message_id=`

Default latest **50** (max 100).  
UI “Load earlier” prepends older pages.  
Realtime append remains compatible.

---

## 10. Pin / mute / archive

Per-member flags on `hrms_message_thread_members`:

| Flag | Behavior |
|------|----------|
| `is_pinned` | Sort to top of inbox |
| `is_muted` | Unread still tracked; quieter attention |
| `is_archived` | Hidden from default inbox; sidebar archived toggle |

API: `POST /thread/{id}/flags`

---

## 11. Group management

| Action | Endpoint |
|--------|----------|
| Rename | `POST /group/{id}/rename` (owner) |
| Members list | existing `GET /group/{id}/members` |
| Add members | `POST /group/{id}/members/add` |
| Remove member | `POST /group/{id}/members/remove` |
| Leave | `POST /group/{id}/leave` |

Permissions enforced in model (not UI-only). Invitation/pending flow preserved.

---

## 12. Realtime handling

- Known thread + `message.new` → direct render / preview (no GET for normal events)
- Unknown `conversation_id` → **no body render**; lightweight thread-list REST reconcile
- Mutations: `message.updated` / `message.deleted` / `reaction.updated` when present
- Reconnect → one REST reconcile (threads + active thread)
- Polling retained with message-id dedupe

---

## 13. Fallback behavior

| Case | Result |
|------|--------|
| `MESSAGING_REALTIME_ENABLED=false` | REST + polling only |
| WS publish fails after REST | Message remains saved |
| REST send fails | No WS publish; failed UX |

Default flag remains **OFF** until product enables for QA.

---

## 14. Tests

| Area | Status |
|------|--------|
| PHP lint (model, API) | Pass |
| Schema migration applied locally | Pass |
| GET thread no longer auto-reads | Pass (code) |
| Explicit mark-read endpoints | Pass (code) |
| Protocol A↔B `message.new` (prior) | Proven |
| Full browser E2E matrix (reply/edit/react/pin/…) | **Manual QA pending** |
| WS disabled fallback | By design (flag off) |

---

## 15. Known WebSocket routing/auth limitations

1. Registration is Factor-ID only (no production token validation).  
2. Live `message.new` often omits `to_user_id`; delivery fan-out may be wider than ideal (`delivered_connections` can be &gt; 2).  
3. HRMS mitigates by rendering only **known/authorized** conversations — this is **not** transport privacy.  
4. Server ACK `for_event_id` is server-generated; correlation uses **outbound `message_id`** pending map.  
5. Fixing routing/auth is a **separate infrastructure task** (do not modify WS server in this HRMS pass).

---

## New API surface (summary)

```text
POST /hrms/messages/thread/{id}/read
POST /hrms/messages/{id}/edit
POST /hrms/messages/{id}/delete
POST /hrms/messages/{id}/reaction
POST /hrms/messages/thread/{id}/flags
POST /hrms/messages/group/{id}/rename
POST /hrms/messages/group/{id}/members/add
POST /hrms/messages/group/{id}/members/remove
POST /hrms/messages/group/{id}/leave
GET  /hrms/messages/search
GET  /hrms/messages/thread/{id}/search
```

(Plus existing send / mark-read / threads / init / attachments.)

---

## Next (explicitly deferred)

```text
presence / typing
voice-video
WSS + token auth
central messaging_db / cross-module service
polling reduction once realtime is product-proven
```
