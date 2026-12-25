# HRMS Messages Realtime E2E Acceptance Report

**Date:** 2026-09-16  
**Endpoint:** `ws://efactor.tech:33060`  
**Identity:** `factor_user_id`  
**Architecture unchanged:** REST/`hrms_db` authoritative · WebSocket notification-only · polling fallback  

---

## Final verdict

```text
REALTIME END-TO-END: NOT PROVEN
```

Recipient **did not** receive a targeted Messaging WebSocket notification. Any near-instant UI update cannot be attributed to WS routing on the live server. Polling remains the only proven delivery path to the recipient client.

---

## Phase A — Realtime settings

| Setting | Before test | During test | After test (restored) |
|---------|-------------|-------------|------------------------|
| `MESSAGING_REALTIME_ENABLED` / `ENABLED` | `false` (env unset) | temporarily `true` | **`false`** |
| `MESSAGING_REALTIME_DEBUG` / `DEBUG` | `false` | temporarily `true` | **`false`** |
| `websocketUrl` | `ws://efactor.tech:33060` | same | same |

Effective during probe: **enabled=1, debug=1**.  
Restored after tests so noisy diagnostics and unproven realtime are not left on by default.

Debug-only console labels (active only when `realtimeDebug` is true):

- `[MSG-WS] refresh triggered` / `[MSG-WS] active-thread refresh triggered`
- `[MSG-POLL] active-thread refresh triggered` / `[MSG-POLL] thread-list refresh triggered`

---

## Phase B — Socket connection / registration

| Check | Result |
|-------|--------|
| WebSocket connected (A & B) | **Yes** — both `Open` to `ws://efactor.tech:33060` |
| A register | Sent `{ "url":"action=realtime_register", "user_id":"177" }` |
| B register | Sent `{ "url":"action=realtime_register", "user_id":"2" }` |
| Factor IDs only | **Yes** — no `hrms_users.id` in WS packets |
| `realtime_registered` reply | **Not observed** — only generic `{ "response":"Hi data from the server!" }` |

### Test users

| Role | Requested | Actual |
|------|-----------|--------|
| User A | `factor_user_id` 177 | **177** Praful Shah (HRMS-linked) |
| User B | `factor_user_id` 182 | **182 exists in `factor_db2.users` but is NOT linked in `hrms_users`** |

**Substitute B:** `factor_user_id` **2** (Balaji Kumar) — HRMS-linked, existing direct thread `direct_key=2:177`.

Two independent HRMS browser sessions were **not** completed (no credentials available in this environment for dual login). Connection/registration proof uses dual `ClientWebSocket` clients with Factor IDs 177 and 2.

---

## Phase C — Prove not polling (critical)

### Method

C# dual-socket probe with UTC ms timestamps:

1. A(177) + B(2) connect and register  
2. A sends IDs-only `chat_send` / `message.changed` notify (`message_id` 9001, 9002)  
3. Capture all inbound frames on A, B, and unrelated C(184)

### Observed frames on B after A notify

- Generic ack: `{ "response":"Hi data from the server!" }`
- Shared IoT: `action=auto_get_nodes_params` (broadcast noise)
- **No** `chat_event` / `message_changed` / `conversation_id` / `message_id` 9001|9002

### Result

```text
B_GOT_TARGETED_CHAT=NO
```

Therefore:

| Field | Value |
|-------|--------|
| A → B WS notification observed | **No** |
| Recipient REST refresh triggered by WS | **No** (no inbound Messaging signal) |
| Time from send to recipient UI via WS | **N/A** |
| Polling refresh before/after WS | WS path never fired; **polling is the only proven recipient path** |

Cannot claim T6−T1 &lt; 8s from WebSocket. UI updates without refresh would still be consistent with the **8s active-thread poll**.

---

## Phase D — Direct chat

| Direction | Persistence | WS notify to peer |
|-----------|-------------|-------------------|
| A(177) → B(2) | DB row created (`REALTIME-E2E-TEST-A-…`) | **Not delivered** to B socket |
| B(2) → A(177) | DB row created (`REALTIME-E2E-TEST-B-…`) | **Not delivered** (same server limitation) |

Browser dual-session UI observation: **not completed** (auth). Persistence/unread verified at DB layer matching the REST commit model.

---

## Phase E — Notification-only design

Outgoing builder (`buildNotifyPacket` in `hrms-messaging-realtime.js`) fields only:

```text
url, event, user_id, from_user_id, to_user_id, conversation_id, message_id, thread_id
```

**No** message body, attachment bytes, or full conversation object in the WS notify packet (code-verified).

Live outbound probe packet matched that shape (no body).

---

## Phase F — Sent / read / unread

Observed DB behavior (existing model; not redesigned):

| Case | Observation |
|------|-------------|
| Sent (A sends) | Sender `factor_user_id=177`: `unread_count=0`, `last_read_message_id` advanced |
| Recipient not “viewing” (B) | `factor_user_id=2`: `unread_count` incremented |
| Reverse B → A | A `unread_count=1` while B cleared |
| Active-thread mark-read | Known: `getMessages()` may mark thread read — unchanged; not re-tested in browser |

Inactive-thread “do not auto-open” is client policy; not exercised in dual-browser this run.

---

## Phase G — WS failure / flag-off fallback

| Check | Result |
|-------|--------|
| Flag restored `ENABLED=false` | **Yes** |
| REST/DB path independent of WS | **Yes** — messages insert/update without any WS delivery |
| Polling remains configured | **Yes** — 8s / 20s / 45s unchanged |

---

## Phase H — Duplicates

| Check | Result |
|-------|--------|
| WS render path appends bubbles | **No** — handler only REST-refreshes |
| Duplicate risk from WS+poll | Low by design (replace message list from REST); **not dual-browser verified** |

---

## Phase I — Group smoke

**Skipped** (direct A↔B acceptance failed on WS routing; no time spent on group realtime).

---

## Phase K — Test data cleanup

Confirmed tables held disposable Messaging test data only (`hii` / `hlo` / `testing` + E2E inserts).

Executed:

```sql
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE hrms_message_attachments;
TRUNCATE TABLE hrms_messages;
TRUNCATE TABLE hrms_message_thread_members;
TRUNCATE TABLE hrms_message_threads;
SET FOREIGN_KEY_CHECKS = 1;
```

Post-truncate counts: **0 / 0 / 0 / 0**.  
`hrms_users` untouched (count unchanged). Schema retained (no DROP).

---

## Post-cleanup smoke

| Check | Result |
|-------|--------|
| Messaging tables empty | **Yes** |
| Messages UI would show no old conversations | **Expected** (empty tables) |
| Fresh REST send + realtime in browser | **Not re-run** (no dual auth session); realtime still **NOT PROVEN** at server |

---

## Scorecard

```text
Realtime feature flag:           false (restored; was true only during probe)
WebSocket connected:             YES (probe A+B)
A registered:                    packet sent (177); no realtime_registered ack
B registered:                    packet sent (2); no realtime_registered ack
A → B WS notification observed:  NO
B → A WS notification observed:  NO
Recipient REST refresh by WS:    NO
Time send → recipient UI (WS):   N/A
Polling before/after WS:         WS never delivered; polling is fallback
Duplicate messages:              design OK; not browser-proven
Sent state:                      OK at DB (sender read advanced)
Read state:                      existing getMessages mark-read unchanged
Unread state:                    OK at DB (recipient unread increments)
WS-disabled polling fallback:    YES (flag off; DB path independent)
Group smoke:                     SKIPPED
Test data cleaned:               YES (4 messaging tables truncated)
Post-cleanup smoke:              empty tables confirmed
```

---

## Why not PASS

PASS requires observed recipient WS Messaging notification **and** REST refresh before the 8s poll.  
Live `:33060` still only returns generic acks + IoT broadcasts; **targeted `to_user_id` delivery was not observed** (same class of failure as Phase 1 routing probe).

**Next dependency:** WebSocket server must emit targeted `chat_event` / `message_changed` to the registered recipient socket. Then re-run this acceptance with dual Factor-linked HRMS browser sessions (177 and a linked peer; link 182 in `hrms_users` if that account is required).
