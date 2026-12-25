# HRMS Messages Realtime Phase 1 Report

**Date:** 2026-09-18 (updated — protocol v1 live delivery + direct UI render)  
**Endpoint:** `ws://efactor.tech:33060`  
**Identity:** E-Factor `factor_user_id`  

---

## Architecture (current)

```text
REST / hrms_db  = durable persistence, initial history, reconnect reconciliation, search
WebSocket v1    = live chat/message.new → direct UI render (no per-message GET /thread)
Polling         = safety fallback (message-id deduped)
```

**Not changed:** Factor-only schema, attachment HTTP upload, feature-flag default **OFF**.

---

## 1. New protocol packet used

### Register

```json
{
  "version": 1,
  "domain": "system",
  "event": "register",
  "user_id": "177",
  "data": {}
}
```

### Observed `system/registered`

```json
{
  "version": 1,
  "domain": "system",
  "event": "registered",
  "user_id": "177",
  "data": { "user_id": "177", "connected_sessions": 1 }
}
```

### Publish after REST commit (`message.send`)

```json
{
  "version": 1,
  "domain": "chat",
  "event": "message.send",
  "user_id": "177",
  "data": {
    "conversation_id": "42",
    "to_user_id": "184",
    "message_id": "501",
    "message_type": "text",
    "message": "LIVE-AB-501",
    "attachments": []
  }
}
```

Groups: one `message.send` per recipient Factor ID.

Legacy `action=chat_send` is fallback-parse only; primary path is protocol v1.

---

## 2. Actual observed `message.new` packet

Live capture (A=177 → B=184), 2026-09-18:

```json
{
  "version": 1,
  "domain": "chat",
  "event": "message.new",
  "event_id": "chat_1789715231858_mq10cbhb",
  "user_id": "177",
  "timestamp": "2026-09-18T07:07:11.858Z",
  "data": {
    "conversation_id": "42",
    "message_id": "501",
    "message_type": "text",
    "message": "LIVE-AB-501",
    "sender_id": "177",
    "attachments": [],
    "status": "sent",
    "created_at": "2026-09-18T07:07:11.858Z"
  }
}
```

Note: live `message.new` **omits** `to_user_id` in `data`. Client accepts when conversation is active or already in the thread list; unknown threads trigger a lightweight thread-list reconcile only (not a message GET).

### Observed `system/ack`

```json
{
  "version": 1,
  "domain": "system",
  "event": "ack",
  "data": {
    "for_event_id": "chat_1789715231858_mq10cbhb",
    "message_id": "501",
    "status": "published",
    "delivered_connections": 7
  }
}
```

`published` ≠ `read`.

---

## 3. Normalization mapping

`HrmsMessagingRealtime.normalizeRealtimeMessage` → page `normalizeRealtimeMessageForUi`:

| WS field | HRMS UI field |
|----------|----------------|
| `data.conversation_id` | `thread_id` |
| `data.message_id` | `id` |
| `data.sender_id` / `user_id` | `sender_factor_user_id` / `sender_id` |
| `data.message` | `body` |
| `data.message_type` | `message_type` |
| `data.created_at` / `timestamp` | `created_at`, `created_time` |
| `data.attachments` | `attachments` |
| (derived) | `is_mine`, `realtime: true` |

Body is always passed through existing `esc()` in `renderMessages` (same as REST).

---

## 4. Direct-render logic

```text
chat/message.new
→ normalize
→ dedupe by message_id
→ if active thread: append to state.messages → renderMessages()
→ else: update thread preview/unread/order (no conversation switch)
```

**Does not** call `refreshActiveThreadSilent()` / `GET /hrms/messages/thread/{id}` for normal live messages.

---

## 5. Dedupe logic

In-memory `state.seenMessageIds` keyed by `String(message_id)`.

Marked when:

- REST history/send responses render
- WS `message.new` is applied
- Before WS publish after send (sender already has REST bubble)

Echo + poll refresh rebuild from REST list using the same ids → no duplicate bubbles.

---

## 6. ACK behavior

`system/ack` with `status: published` stored in `state.realtimePublishStatus[messageId]`.

Debug logs delivered_connections. Does **not** mark messages read.

---

## 7. Initial-history REST behavior

Unchanged:

```text
GET /hrms/messages/init | /threads | /thread/{id}
```

WebSocket does not replace first paint / history.

---

## 8. Reconnect reconciliation

On socket re-open after a prior connection:

```text
onReconnect → loadThreadsSilent + refreshActiveThreadSilent (once)
```

That is the DB sync point — not every live message.

---

## 9. Attachment handling

- Upload remains HTTP multipart via existing send API  
- WS may carry `attachments: []` metadata only  
- No binary over WebSocket  
- If metadata lacks enough to render a downloadable row, user relies on REST history/poll (no full-thread fetch forced per text message)

---

## 10. Exact A→B and B→A live results

| Test | Result |
|------|--------|
| A(177) → B(184) `message.new` on B | **YES** (`LIVE-AB-501`) |
| B(184) → A(177) `message.new` on A | **YES** (`LIVE-BA-502`) |
| A receives `system/ack` published | **YES** |
| `system/registered` both sides | **YES** |

Protocol-level two-client delivery is **proven**.

Full HRMS browser dual-session (REST commit → publish → direct bubble with DevTools proving no thread GET) still requires enabling the flag and two Factor-linked HRMS logins in browsers.

---

## 11. Normal realtime receive vs DB fetch

Client design: **no** `GET /thread` on normal `message.new`.

Reconnect / initial load / polling still use REST.

---

## 12. Persistence still in HRMS DB

Send flow unchanged:

```text
POST /hrms/messages/send → DB COMMIT → response IDs/body
→ then chat/message.send over WebSocket
```

If WS fails, message remains in `hrms_messages`; polling/history recover it.

---

## Feature flags

| Flag | Default |
|------|---------|
| `MESSAGING_REALTIME_ENABLED` | **false** |
| `MESSAGING_REALTIME_DEBUG` | false |

Enable for UI QA:

```text
MESSAGING_REALTIME_ENABLED=1
MESSAGING_REALTIME_DEBUG=1
```

---

## Changed files

| File | Change |
|------|--------|
| `HRMS_Assets/js/hrms-messaging-realtime.js` | Protocol v1 register/send/receive/ack; content publish |
| `app/Views/Hrms/pages/messages.php` | Direct render, dedupe, reconnect reconcile, publish body |
| `API/V1/HRMS/HRMSMessagesApiController.php` | `realtime_notify` includes `body` + `message_type` |
| `app/Config/HRMS_MessagingRealtime.php` | Docs updated; default still OFF |
| `docs/hrms/HRMS_MESSAGES_REALTIME_PHASE1_REPORT.md` | This document |

---

## Not in this patch

Typing, presence, polling reduction, WSS, token auth, `messaging_db`.
