# WebSocket `:33060` Targeted Chat Routing — Investigation Report

**Date:** 2026-09-16  
**Endpoint:** `ws://efactor.tech:33060` → `117.203.102.216:33060`  
**Scope requested:** Add minimal user-routing for HRMS Messages on the **existing** server (no redesign, no IoT breakage, no HRMS code changes)

---

## Status: BLOCKED — server source not accessible from this workspace

### What was verified

| Check | Result |
|-------|--------|
| DNS `efactor.tech` | `117.203.102.216` (remote) |
| TCP/WebSocket handshake to `:33060` | **Works** (`101 Switching Protocols`) |
| Response headers | Minimal upgrade; **no `Server:` fingerprint** |
| Local listen on `:33060` | **mysqld.exe** (Ampps MySQL) — **not** the chat/IoT WS process |
| Source in `c:\Program Files\Ampps\www` | **Absent** (also documented in `PLAN.md`) |
| Source under Desktop / Documents / Downloads | **Not found** (guide docx only) |
| SSH / mapped drive / Docker / WSL to host | **Not available** on this machine |
| Live behavior today | Accepts packets; replies `{ "response": "Hi data from the server!" }`; **no targeted `chat_event`** |

### Conclusion

The process serving **HRMS/IoT realtime** is **not running in this Ampps/www tree**. It runs on the **remote** host behind `efactor.tech:33060`. Without the server project path (or SSH/deploy access), the required registry / `realtime_register` / `chat_send` / disconnect changes **cannot be applied** without violating:

- “Do NOT redesign or replace the server”
- “Do NOT break existing IoT functionality”

**No HRMS files were changed for this task.**

---

## Required to unblock

Provide **one** of:

1. Local/checkout path of the WebSocket server repo (Node/Java/PHP/etc.), **or**
2. SSH / deploy access to `117.203.102.216` (or the host that actually binds `:33060` for WS), **or**
3. Open that server project as the Cursor workspace root so the agent can edit it in place

Once available, implement the patch below **as an additive action branch** next to existing IoT handlers — do not rewrite global packet parsing.

---

## Intended patch contract (ready to apply)

### Connection registry

```text
userId (string) -> Set/List of live socket connections
socket         -> registered userId (or null)
```

Example:

```text
"177" -> [socketA, socketB]
"182" -> [socketC]
```

Multi-tab: registering again **adds** a socket; never closes prior sockets for that user.

### `action=realtime_register`

On:

```json
{ "url": "action=realtime_register", "user_id": "177" }
```

1. Bind **this** socket → `"177"`
2. Add socket to registry[`"177"`]
3. Reply **only to that socket**:

```json
{
  "url": "action=realtime_registered",
  "user_id": "177",
  "connected_sessions": 2
}
```

### `action=chat_send`

On:

```json
{
  "url": "action=chat_send",
  "user_id": "177",
  "conversation_id": "123",
  "to_user_id": "182",
  "message_id": "456",
  "message": "Hello"
}
```

1. Sender identity = **socket’s registered user** (ignore/mismatch-reject packet `user_id` if different)
2. Deliver **only** to sockets in registry[`to_user_id`]:

```json
{
  "url": "action=chat_event",
  "from_user_id": "177",
  "to_user_id": "182",
  "conversation_id": "123",
  "message_id": "456",
  "message": "Hello"
}
```

3. Ack **only** to sender:

```json
{
  "url": "action=chat_ack",
  "message_id": "456",
  "to_user_id": "182",
  "delivered_connections": N,
  "offline": (N == 0)
}
```

No message store on the WS server (HRMS REST already persisted).

### Disconnect cleanup

- Remove **only** the closed socket from its user’s set  
- If set empty → delete user entry  
- Prevent stale leaks

### IoT isolation (critical)

Leave unchanged:

- `action=auto_get_nodes_params`
- all other existing `action=...` IoT paths
- current device broadcast/subscription behavior

Chat handling must be a **separate branch** on `realtime_register` / `chat_send` (and optionally ignore other actions as today).

Do **not** replace the generic `"Hi data from the server!"` path for IoT unless that reply is already the catch-all for unknown actions; chat actions should return the structured replies above instead of that generic string.

---

## Tests already run against live `:33060` (pre-patch)

Dual `ClientWebSocket` probe (prior Phase 1 + reconfirmed behavior):

```text
A register user_id=177
B register user_id=182
A chat_send → to_user_id=182

Observed:
  A: generic ack only
  B: generic ack only
  B chat_event count: 0
```

**Targeted 177 → 182 delivery is NOT proven on production today.**

Post-patch acceptance tests (to run after server access):

1. A/B receive `realtime_registered`
2. A `chat_send` → B gets `chat_event`; A gets `chat_ack` with `delivered_connections >= 1`
3. Unrelated socket receives **no** `chat_event`
4. B disconnect → A send → `offline: true`, `delivered_connections: 0`
5. Two B tabs → both get event; ack `delivered_connections: 2`
6. IoT `auto_get_nodes_params` traffic still flows

---

## Deliverable checklist (this pass)

| Item | Result |
|------|--------|
| WebSocket server file(s) changed | **None** — source inaccessible |
| Connection registry | Spec only (above) |
| Registration / chat / disconnect / multi-tab / offline | Spec only |
| Proof 177→182 targeted delivery | **Failed** on current live server |
| Proof unrelated sockets excluded | N/A until routing exists |
| IoT still operational | Live IoT traffic still observed on the socket (unchanged by us) |
| HRMS code changes | **None** |

---

## Next step

Point the agent at the **actual WebSocket server codebase** (or grant host access). Implementation will be limited to additive `realtime_register` / `chat_send` / disconnect registry handlers matching this contract.
