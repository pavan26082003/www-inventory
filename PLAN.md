# E-Factor Central Messaging Service — Architecture & Migration Plan

**Document status:** Read-only codebase audit (no application changes).  
**Audit date:** 2026-09-16  
**Runtime targets:** PHP 7.4.33, CodeIgniter 4, MySQL, vanilla JS (HRMS Messages UI).

---

# 1. Executive Summary

The E-Factor / HRMS codebase already ships a **working HRMS Messages** feature: server-rendered UI in `app/Views/Hrms/pages/messages.php`, JSON APIs in `API/V1/HRMS/HRMSMessagesApiController.php`, and persistence in **`hrms_db`** tables (`hrms_message_*`). Delivery is **HTTP + polling** (8s / 20s / 45s timers). There is **no** HRMS WebSocket client and **no** messaging use of `ws://efactor.tech:33060` in the active HRMS path.

**Authentication** for the main web app is **CodeIgniter session-based** (`ci_session` → `ci_sessions`, keys `user_id` + `type`). The authoritative logged-in identity is **`users.id`** in the main Factor database (loaded via `Users_model::get_valid_authenticated_user()`). The standard **`Signin` → `authenticate()` flow does not issue a reusable API access token** (no JWT/Bearer from web login in the inspected path).

**Messaging identity today is wrong for a global service:** all message tables and APIs use **`hrms_users.id`** (local HRMS PK), not **`factor_user_id`**. The column **`hrms_users.factor_user_id`** exists and is documented in `HRMSEmployeeModel` as **`factor_db2.users.id`**, while **`hrms_users.external_user_id`** stores **`erp_users.id`** for the HRMS portal bridge (`HRMSBaseController`).

**WebSocket:** References to `ws://efactor.tech:33060` appear only in **legacy/dated Items views and archived controllers**, using legacy **`url` / `action=...`** style payloads—not the HRMS Messages stack. **WebSocket server source code is not present in this repository**; token validation, `domain`/`event` chat routing, and offline behavior **cannot be verified from the repo alone**.

**Recommended direction:** Introduce an **independent Messaging Service** + **`messaging_db`** keyed by **`factor_user_id`**, keep **HRMS Messages UI** as the first client, use **REST as source of truth**, add **realtime notifications** via the existing WS endpoint only after server protocol is confirmed with ops, and retain **legacy HRMS tables + polling** as rollback until migration is proven.

---

# 2. Verified Current Architecture

| Layer | Path / symbol | Role |
|--------|----------------|------|
| Main auth gate | `app/Controllers/Security_Controller.php` | Loads `$this->login_user` from session `user_id` via `Users_model::get_valid_authenticated_user()` |
| Sign-in | `app/Controllers/Signin.php` | Form login; redirects if session already has `user_id` |
| User model | `app/Models/Users_model.php` | `authenticate()`, `login_user_id()`, `get_valid_authenticated_user()`, `clear_login_session()` |
| Session config | `app/Config/App.php` | `DatabaseHandler`, cookie `ci_session`, table `ci_sessions`, TTL 7200s |
| HRMS bridge | `app/Controllers/HRMS/HRMSBaseController.php` | Maps main site `login_user->id` → `hrms_users` via **`external_user_id`** (ERP id); exposes `getHrmsUserId()` → **`hrms_users.id`** |
| HRMS pages | `app/Controllers/HRMS/HRMSController.php` | Route partial `messages` → view `Hrms/pages/messages` |
| Messages API | `API/V1/HRMS/HRMSMessagesApiController.php` | All `/hrms/messages/*` endpoints |
| Messages model | `app/Models/HRMS/HRMSMessageModel.php` | Threads, members, messages, attachments, read state |
| Announcements API | `API/V1/HRMS/HRMSAnnouncementsApiController.php` | Coupled on Messages page (separate tables) |
| Routes | `app/Config/HRMS_Routes.php` | Registers messages + announcements routes (and `/api/v1/hrms/...` aliases) |
| Shell badges | `HRMS_Assets/js/hrms.js` | `GET /hrms/messages/init` for notification menu counts (on menu open, not interval poll) |
| Dashboard counts | `app/Models/HRMS/HRMSDashboardModel.php` | `getMessageCounts()` sums `hrms_message_thread_members.unread_count` for **`hrms_users.id`** |
| Storage | `app/Services/HRMS/HRMSStorageService.php` | Message uploads use **`brandKey($brandId, 'messages', $threadId)`** (brand-scoped); canonical employee paths use `factor_user_id` |
| Legacy ERP chat realtime | `app/Views/includes/topbar.php` | **Pusher** (`private-user-channel-{login_user->id}`), not port 33060 |
| Legacy IoT WS (non-HRMS) | `app/Views/items/page_222.php`, dated `Items_*.php` | Client to `ws://efactor.tech:33060`; commented JS; PHP `WebSocket\Client` samples |

**Autoload note:** Routes reference `\Api\V1\HRMS\...`; namespace `Api` maps to `API/` per project autoload conventions.

**Out of scope but noted:** Temporary debug logging to `debug-cf33d1.log` exists in `Security_Controller.php` and `Signin.php` from a prior auth fix—unrelated to messaging; cleanup not part of this plan.

---

# 3. Current Authentication Model

## 3.1 Main E-Factor web login

1. User submits credentials to **`Signin`** (POST `signin/authenticate` or equivalent route).
2. **`Users_model::authenticate($email, $password, $user_type)`** validates against the main **`users`** table (prefixed via CI DB config).
3. On success, CI session receives:
   - **`user_id`** — integer primary key of **`users.id`** (Factor user).
   - **`type`** — e.g. `admin`, `vendor`, or lowercase `user_type`.
4. **`Security_Controller`** constructor reads `login_user_id()` and hydrates **`$this->login_user`** via **`get_valid_authenticated_user($user_id)`**, which re-validates: not deleted, `status='active'`, `disable_login=0`.

**Session storage:** `CodeIgniter\Session\Handlers\DatabaseHandler`, cookie name **`ci_session`**, save path table **`ci_sessions`** (`app/Config/App.php`).

## 3.2 Access token for WebSocket / API?

**Finding: No reusable access token is produced on the main web login path inspected.**

- `Users_model::authenticate()` only sets session keys; it does **not** set `access_token`, JWT, or Bearer values.
- `get_valid_authenticated_user()` SELECT list does not include token fields for session use.
- A separate snapshot **`app/Views/items/api (21-01-2025).php`** references JWT/`users.access_token` for an Items API context; it is **not** wired into HRMS Messages or `Signin`.

**Implication for Messaging:** WS `register` **`token`** cannot be assumed available in the browser after normal ERP login. Options for later phases (not implemented here): session cookie + server-side WS auth bridge, short-lived messaging ticket issued by Messaging API after session verification, or WS server changes—**pending deployed WS capabilities**.

## 3.3 HRMS Messages API authentication

Every messages endpoint uses **`HRMSMessagesApiController::guardMessageRequest()`**:

1. **`requireHrmsAjaxLogin()`** — requires main session + resolved HRMS context (`can_login`, active status).
2. **`requireHrmsPermission('messages', $action)`** — `$action` is `'view'` or `'send'`.

Identity for authorization inside messaging is **`getHrmsUserId()`** → **`hrms_context['hrms_user_id']`** → **`hrms_users.id`**, **not** `login_user->id` directly and **not** `factor_user_id`.

## 3.4 WebSocket registration token validation

**Cannot verify from this repository.** No WebSocket server implementation, listener on port 33060, or handlers for `system/register`, `domain: chat`, or `message.send` exist in application source. Any token validation on the deployed server must be confirmed with infrastructure owners or server source outside this repo.

---

# 4. Identity Model

## 4.1 Identifiers (verified relationships)

```text
E-Factor web session
    session.user_id  ──►  main DB users.id  (= Factor / "login" user id)
                              │
                              │  HRMSEmployeeModel: factor_user_id stores factor_db2.users.id
                              ▼
                    hrms_users.factor_user_id  (nullable, bigint)
                              │
    HRMS portal bridge       │
    login_user->id matched   │  (when launching HRMS: URL user_id must match authenticated user)
    to ERP user id           ▼
                    hrms_users.external_user_id  (= erp_db.erp_users.id in current design)
                              │
                              ▼
                    hrms_users.id  (HRMS internal PK — used by Messages today)
```

| Identifier | Where stored | Used by Messages today? | Global messaging target |
|------------|--------------|---------------------------|-------------------------|
| **`users.id`** (main) | Main app DB | No (indirect via HRMS bridge) | Same value as **`factor_user_id`** when synced |
| **`factor_user_id`** | `hrms_users.factor_user_id` | **No** | **Yes — authoritative** |
| **`external_user_id`** | `hrms_users.external_user_id` | Bridge only (`HRMSBaseController`) | No — ERP portal id |
| **`hrms_users.id`** | `hrms_users.id` | **Yes** — all `sender_id`, member `user_id`, `direct_key` | **No** — module-local only |
| **`login_user->id`** | Session-derived object | HRMS entry validation | Maps to Factor id; use **`factor_user_id`** in messaging_db |

**Documentation in code:** `app/Models/HRMS/HRMSEmployeeModel.php` (~807): *"HRMS external_user_id continues to store the ERP user id; factor_user_id stores factor_db2.users.id."*

**Backward compatibility note (same file):** Older rows may have stored Factor id in `external_user_id`; newer rows use ERP id in `external_user_id`. `HRMSMessageModel::resolveMessageUserId()` resolves **`hrms_users.id`** by local id, **`external_user_id`**, or email—not by `factor_user_id`.

## 4.2 Proof that `hrms_users.id != factor_user_id`

1. **Schema:** `hrms_users` has separate columns `id` (AUTO_INCREMENT PK) and `factor_user_id` (nullable). See backup `writable/backups/hrms_mysql_compat/hrms_db_pre_compat_20260826_103955.sql` (`CREATE TABLE hrms_users`).
2. **Messaging data:** `hrms_message_threads.direct_key` uses **HRMS ids**, e.g. `'1:41'`, `'59:65'` (backup INSERTs)—not Factor ids.
3. **Audit script:** `writable/sql/employee_master_identity_audit.sql` explicitly counts rows where `factor_user_id <> external_user_id` and tracks missing `factor_user_id`—intended for manual read-only runs.

**Do not** assign synthetic `factor_user_id` during migration.

## 4.3 Resolving Factor id for a messaging actor (future)

For each `hrms_users.id` referenced in legacy message data:

```sql
-- Conceptual (run read-only in migration tooling later)
SELECT id AS hrms_user_id, brand_id, factor_user_id, external_user_id, status, can_login
FROM hrms_users WHERE id = ?;
```

Migration rule: **`messaging_*`.membership and sender columns = `factor_user_id` only when `factor_user_id > 0` and user is eligible.**

---

# 5. Current HRMS Messages Flow

## 5.1 End-to-end diagram

```text
app/Views/Hrms/pages/messages.php  (inline JS)
    │  fetch(..., credentials: 'same-origin')
    ▼
app/Config/HRMS_Routes.php
    │  GET/POST hrms/messages/*
    ▼
API/V1/HRMS/HRMSMessagesApiController
    │  guardMessageRequest → getHrmsBrandId(), getHrmsUserId()
    ▼
app/Models/HRMS/HRMSMessageModel
    ▼
hrms_db: hrms_message_threads | hrms_message_thread_members |
        hrms_messages | hrms_message_attachments
```

**Page load:** `HRMSController` serves partial **`messages`** → `messages.php` calls **`GET /hrms/messages/init`** → `getInitialData()`.

## 5.2 API routes and controller methods

| HTTP | Route | Controller method |
|------|--------|-------------------|
| GET | `hrms/messages/init` | `init()` |
| GET | `hrms/messages/users/search` | `searchUsers()` |
| GET | `hrms/messages/threads` | `threads()` |
| GET | `hrms/messages/thread/{id}` | `thread($id)` |
| POST | `hrms/messages/start-direct` | `startDirect()` |
| POST | `hrms/messages/start-group` | `startGroup()` |
| POST | `hrms/messages/thread/{id}/accept` | `acceptThread($id)` |
| POST | `hrms/messages/thread/{id}/decline` | `declineThread($id)` |
| GET | `hrms/messages/group/{id}/members` | `groupMembers($id)` |
| POST | `hrms/messages/send` | `send()` |
| POST | `hrms/messages/mark-read` | `markRead()` |
| GET | `hrms/messages/attachment/{id}` | `downloadAttachment($id)` |

Duplicate aliases under `/api/v1/hrms/messages/...` in the same routes file.

## 5.3 Conversations

### Direct

- **Create:** `HRMSMessagesApiController::startDirect()` → `HRMSMessageModel::startDirectThread($brandId, $currentUserId, $targetUserId)`.
- **`direct_key`:** `buildDirectKey($userA, $userB)` → `min(id):max(id)` using **`hrms_users.id`** (`HRMSMessageModel` ~1391–1395).
- **Uniqueness:** DB `UNIQUE (brand_id, direct_key)` on `hrms_message_threads`.
- **Invitation:** New direct thread: owner **`active`**, target **`pending`**. Target must **`acceptThreadInvitation()`** before `canSendInThread()` allows send. Existing thread may return `requires_acceptance: true` without creating duplicate.

### Group

- **Create:** `startGroup()` → `startGroupThread($brandId, $currentUserId, $title, $memberIds)`.
- **Members:** Owner + invited members; pending/active semantics analogous to direct (see `acceptThreadInvitation`, `declineThreadInvitation`).

### Membership access

- **`canAccessThread()`** — member `status IN ('active','pending')`, thread `status='active'`.
- **`canSendInThread()`** — requires active membership rules (invitation accepted).

## 5.4 Messages

- **Send:** `POST send` → `sendMessage()` — transaction insert `hrms_messages`, attachments, update thread last message, increment **`unread_count`** for other active members, set sender read to latest.
- **Retrieve:** `getMessages($brandId, $userId, $threadId)` — **`ORDER BY id ASC LIMIT 500`**, excludes `is_deleted=0`.
- **After send:** Controller reloads **full** message list via `getMessages()` (not incremental cursor).
- **Edit/delete:** Column **`is_deleted`** exists; **no** controller/model method exposed to soft-delete or edit message body in the inspected API. UI has no edit/delete flow.

## 5.5 Read / unread

| Mechanism | Location |
|-----------|----------|
| **`unread_count`** | `hrms_message_thread_members.unread_count` — incremented on send for other members (`sendMessage` UPDATE) |
| **Last read** | `last_read_message_id`, `last_read_at` on same table |
| **Mark read** | `markThreadRead($brandId, $userId, $threadId, $lastMessageId)` |

**Critical behavior — fetch marks read:**

1. **`getMessages()`** calls **`markThreadRead(..., $lastMessageId)`** after loading rows (~379–381).
2. **`thread()`** API calls **`getMessages()`** then **`markThreadRead()`** again without message id (~146–149).
3. **`POST hrms/messages/mark-read`** exists but **`messages.php` does not call it** for threads (only announcements use `/mark-read` via `annRequest`).

**Polling side effect:** `refreshActiveThreadSilent()` (8s) re-fetches the active thread → **repeated mark-read** on every poll while a conversation is open.

**Read receipts in UI:** Derived in **`getReadReceiptsForThread()`** from members’ `last_read_message_id` vs message ids (not a separate receipt table).

**Dashboard / shell:** `HRMSDashboardModel::getMessageCounts()` and `hrms.js` init use **`hrms_users.id`** scoped by brand.

## 5.6 Polling (verified intervals)

In `app/Views/Hrms/pages/messages.php` (~3554–3556):

| Timer | Interval | Function |
|-------|----------|----------|
| Active thread | **8000 ms** | `refreshActiveThreadSilent` |
| Thread list | **20000 ms** | `loadThreadsSilent` |
| Announcements | **45000 ms** | `loadAnnouncementsSilent` |

**Shell (`hrms.js`):** No dedicated messages polling interval; notification dropdown fetches **`/hrms/messages/init`** when opened.

## 5.7 Attachments

- **Upload:** `collectUploadedAttachments()` in API controller — max **8** files, **15 MB** each, extensions: `jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,csv,txt`.
- **Storage:** `HRMSStorageService::brandKey($brandId, 'messages', (string)$threadId)` → files under brand HRMS messages path; DB `file_path` via `publicUrlPath()`.
- **Legacy rows** in backup still show `files/timeline_files/hrms_messages/...` — download supports legacy FCPATH fallback.
- **Metadata:** `uploaded_by_user_id` = **`hrms_users.id`**.

## 5.8 Announcements (coupled UI)

Same page tab; routes **`hrms/announcements/*`** → `HRMSAnnouncementsApiController`. Separate schema (not `hrms_message_*`). Polling **45s** as above. **Not** in scope for first messaging_db cut unless product requires unified service later.

## 5.9 Permissions

- Module permission key: **`messages`** with actions **`view`** / **`send`** (`guardMessageRequest`).
- `HRMSController` maps page `messages` to `messages.view`.

---

# 6. Current Database Schema

**Database:** HRMS messaging tables live in **`hrms_db`** (per backups and `Config\HRMS_Database`). No `messaging_db` exists today.

## 6.1 `hrms_message_threads`

| Column | Notes |
|--------|--------|
| PK | `id` bigint unsigned |
| Isolation | `brand_id` |
| Type | `thread_type` enum `direct`,`group` |
| Direct | `direct_key` varchar(100), UNIQUE `(brand_id, direct_key)` — **HRMS user ids** |
| Meta | `title`, `created_by_user_id` (**hrms_users.id**), last message fields |
| Status | `status` enum `active`,`archived`,`deleted` |
| Timestamps | `created_at`, `updated_at` |

## 6.2 `hrms_message_thread_members`

| Column | Notes |
|--------|--------|
| PK | `id` |
| FK logical | `thread_id`, `user_id` (**hrms_users.id**) |
| Read state | `last_read_message_id`, `last_read_at`, **`unread_count`** |
| Invite | `status` enum `pending`,`active`,`left`,`removed` |
| UNIQUE | `(thread_id, user_id)` |

## 6.3 `hrms_messages`

| Column | Notes |
|--------|--------|
| PK | `id` |
| Sender | **`sender_id` → hrms_users.id** (COMMENT in schema) |
| Content | `message_type` text/attachment/system, `body`, `has_attachments` |
| Soft delete | `is_deleted`, `deleted_at` (unused by API) |
| Index | `(thread_id, created_at)` |

## 6.4 `hrms_message_attachments`

| Column | Notes |
|--------|--------|
| PK | `id` |
| Links | `thread_id`, `message_id` |
| Uploader | **`uploaded_by_user_id` → hrms_users.id** |
| File | `original_name`, `stored_name`, `file_path`, `mime_type`, `extension`, `size_bytes` |

**Foreign keys:** Backup DDL uses indexes but not always explicit FK constraints—treat as logical references.

---

# 7. Current WebSocket Implementation

## 7.1 Verified in repository

| Question | Answer |
|----------|--------|
| WS server source in repo? | **No** |
| HRMS Messages uses WS? | **No** |
| References to `33060`? | **Yes** — legacy Items views (`app/Views/items/page_222.php`, duplicates under `Views/items/`), archived `Items_*.php` controllers, PHP `WebSocket\Client` import in `app/Controllers/Items.php` without active `33060` send in current `Items.php` body |
| Legacy packet shape | Example commented: `{ url: 'action=node_details', token: 'your_token', ... }` — IoT-style |
| JS client | Commented `new WebSocket('ws://efactor.tech:33060')` in `page_222.php` |
| ERP module chat | **Pusher** in `topbar.php`, channel `private-user-channel-{login_user->id}` |

## 7.2 Described by external protocol (not verified in repo)

- Envelope: `version`, `domain` (`system` / `chat`), `event` (`register`, `message.send`, …), `user_id`, `token`, `data`.
- Chat events: `message.new`, read/delivery, typing, presence.

## 7.3 Unable to verify without server / ops

- User-specific registration and multi-tab routing
- `domain`/`event` support vs legacy-only `action=`
- Token validation and auth source
- Global broadcast vs targeted delivery
- Offline queue / missed events
- Interaction between IoT traffic and chat namespaces

**Conclusion:** Plan assumes **intent** to use `ws://efactor.tech:33060`, but **Phase 0 must confirm** deployed behavior before HRMS relies on it. Do **not** build a second gateway unless inspection proves the existing server cannot support required events.

---

# 8. Gap Analysis

| Area | Current | Target | Gap | Risk |
|------|---------|--------|-----|------|
| Authentication | CI session cookie | Messaging API trusts session / server-side Factor id | No Bearer token; WS register token undefined | High — WS auth design blocked until clarified |
| Identity | `hrms_users.id` in all message tables | `factor_user_id` globally | Full remap + missing factor rows | High — wrong recipient if mapped incorrectly |
| Persistence | `hrms_db.hrms_message_*` | `messaging_db` | New schema + dual-write/read period | Medium — data drift if parallel systems diverge |
| API surface | HRMS-scoped `/hrms/messages/*` | Module-neutral `/messaging/api/v1/*` | New service + adapter layer | Medium |
| Realtime | Polling 8s/20s | WS notify + REST reconcile | No client; server protocol unverified | High |
| Read state | GET thread ⇒ mark read | Explicit mark-read + optional WS `message.read` | UI/API coupling; poll hammers read | Medium — wrong unread for multi-tab |
| Attachments | Brand-scoped HRMS storage paths | Messaging metadata + authorized download | Path migration / dual storage | Medium |
| Security | HRMS permission `messages` | Cross-module authz by factor + brand | Broader attack surface | High |
| Migration | Single DB | ETL + legacy fallback | Employees without `factor_user_id` | High — silent wrong identity |
| PHP runtime | 7.4.33 | Same | Must avoid PHP 8 syntax in new code | Low if enforced |
| Announcements | Separate HRMS feature | Optional later unify | Out of initial core | Low |

---

# 9. Proposed Messaging Architecture

```text
                        E-Factor Authentication (CI session)
                                 │
                         users.id (= factor_user_id when synced)
                                 │
             ┌───────────────────┴──────────────────┐
             │                                      │
        HTTP REST                           ws://efactor.tech:33060
    Messaging Service API                   (notifications only)
             │                                      │
             ▼                                      │
       messaging_db                                 │
             ▲                                      │
             └──────── emit after DB commit ────────┘
                      (message.new, message.read, …)

Phase 1 client:

Existing HRMS Messages UI (messages.php)
          │
          ├── Messaging REST API (adapter or direct)
          └── WS client (when enabled) + polling fallback
```

**Deployment assumption (typical AMPPS / current stack):** Messaging Service as a **CodeIgniter 4 app module or sibling app** on the same host, PHP 7.4, MySQL **`messaging_db`** on the same server, file storage compatible with existing `files/` roots or brand/user keys.

**Rules:**

- **REST authoritative** for persist, history, membership, read state, uploads.
- **WebSocket** for notify/sync only; failure to emit must **not** roll back DB commit.
- **No WSS** in initial phases.
- **Legacy `hrms_message_*` untouched** until cutover proven; feature flag to call legacy API.

---

# 10. Proposed `messaging_db`

All participant references use **`factor_user_id`** (bigint unsigned, NOT NULL on active members). **`brand_id`** (or `company_id`) on every tenant-scoped row for isolation.

## 10.1 `messaging_conversations`

| Column | Type (conceptual) | Notes |
|--------|-------------------|--------|
| `id` | bigint PK | Surrogate |
| `brand_id` | bigint | Tenant isolation |
| `conversation_type` | enum direct, group | |
| `direct_key` | varchar(100) NULL | `min(factor_id):max(factor_id)` per brand |
| `title` | varchar(180) NULL | Groups |
| `created_by_factor_user_id` | bigint | |
| `last_message_id` | bigint NULL | Denormalized |
| `last_message_at` | datetime NULL | |
| `last_message_preview` | varchar(500) NULL | |
| `status` | enum active, archived, deleted | |
| `created_at`, `updated_at` | datetime | |

**Indexes:** UNIQUE `(brand_id, direct_key)` WHERE direct; `(brand_id, last_message_at)`; `(brand_id, status)`.

## 10.2 `messaging_conversation_members`

| Column | Notes |
|--------|--------|
| `id` PK | |
| `brand_id`, `conversation_id` | |
| **`factor_user_id`** | Authoritative member identity |
| `member_role` | owner, member |
| **`last_read_message_id`**, **`last_read_at`** | Per-member read cursor |
| **`unread_count`** | Denormalized counter |
| `is_archived`, `is_muted` | |
| `status` | pending, active, left, removed |
| `created_at`, `updated_at` | |

**UNIQUE** `(conversation_id, factor_user_id)`.

## 10.3 `messaging_messages`

| Column | Notes |
|--------|--------|
| `id` PK | |
| `brand_id`, `conversation_id` | |
| **`sender_factor_user_id`** | Never trust client-supplied id without session match |
| `message_type` | text, attachment, system |
| `body` | text NULL |
| `reply_to_message_id` | bigint NULL — reply-ready |
| `has_attachments` | tinyint |
| `is_deleted`, `deleted_at` | |
| `client_message_id` | varchar(64) NULL — idempotency optional |
| `created_at`, `updated_at` | |

**Index:** `(conversation_id, id)` for cursor pagination.

## 10.4 `messaging_attachments`

| Column | Notes |
|--------|--------|
| `id` PK | |
| `brand_id`, `conversation_id`, `message_id` | |
| **`uploaded_by_factor_user_id`** | |
| `original_name`, `stored_name`, `storage_key`, `mime_type`, `extension`, `size_bytes` | |
| `created_at` | |

## 10.5 Optional later tables

- **`messaging_message_read_receipts`** — per `(message_id, factor_user_id)` if granular receipts beyond cursor needed.
- **`messaging_migration_map`** — `legacy_hrms_thread_id` → `conversation_id` for cutover (temporary).

## 10.6 Read state design recommendation

**Primary:** Keep **`last_read_message_id` + `unread_count` on `messaging_conversation_members`** (matches proven HRMS pattern, efficient for list UI).

**Secondary (Phase 6+):** Add **`messaging_message_read_receipts`** only if product requires per-message ticks for groups >2 without inferring from cursor.

**Justification:** Member row updates are cheap for unread badges; separate receipt table adds write amplification on every mark-read but enables precise WS `message.read` payloads. Start with member cursor; add receipts when realtime read UI is required.

---

# 11. HRMS → Messaging Migration

## 11.1 Mapping pipeline

```text
hrms_message_threads.id
hrms_message_thread_members.user_id  ──► JOIN hrms_users ON id
hrms_messages.sender_id              ──► hrms_users.factor_user_id
hrms_message_attachments.uploaded_by_user_id
        │
        ├── factor_user_id > 0  ──► migrate to messaging_db
        └── factor_user_id missing/0 ──► see §11.3
```

**Direct key migration:** Recompute `direct_key` from **Factor ids**, not copied HRMS `direct_key` strings.

**IDs:** Preserve legacy ids in `messaging_migration_map` for support; new PKs in `messaging_db`.

## 11.2 Entity mapping

| Legacy | New |
|--------|-----|
| `hrms_message_threads` | `messaging_conversations` |
| `hrms_message_thread_members` | `messaging_conversation_members` |
| `hrms_messages` | `messaging_messages` |
| `hrms_message_attachments` | `messaging_attachments` |

Copy: titles, timestamps, invitation status, unread counts, last read fields, message bodies, attachment metadata (files copied or referenced by stable storage key—**no silent path rewrite** without verification).

## 11.3 Users without valid `factor_user_id`

**Recommended safest approach:**

| Category | Handling |
|----------|----------|
| Active messaging participants with **`factor_user_id > 0`** | Migrate normally |
| Rows with **missing/zero `factor_user_id`** but `can_login=1` | **Skip with report**; remain in **legacy HRMS only** until Employee Master / eFactor sync completes |
| Historical threads involving only skipped users | **Do not migrate** or migrate thread with excluded members documented |
| **Never** | Assign fake/global Factor id |

Run read-only counts from `writable/sql/employee_master_identity_audit.sql` before any ETL.

## 11.4 Cutover strategy

1. **Dual-read shadow mode** — compare legacy vs new counts (optional Phase 3).
2. **Feature flag** in HRMS UI — `MESSAGING_USE_CENTRAL_API=false` default.
3. On cutover, UI calls Messaging API; legacy tables **read-only** backup.
4. Rollback — flip flag back to `/hrms/messages/*` without dropping `messaging_db`.

---

# 12. WebSocket Integration Plan

**Endpoint:** `ws://efactor.tech:33060` (no WSS yet).

## 12.1 Client lifecycle (HRMS first)

1. **Connect** after HRMS session established (user on Messages page or shell).
2. **Register** — send documented envelope when protocol confirmed:
   - `user_id`: **`factor_user_id`** (stringified), **not** `hrms_users.id`.
   - **`token`:** **TBD** — if no token exists, use **server-issued short-lived register ticket** from Messaging API **or** omit only if ops confirm WS accepts session-less register (unlikely).
3. **Ack / error** — handle `system/registered`, `system/error`; backoff reconnect.
4. **Events subscribed:** `message.new`, `conversation.updated`, `message.read` (later), invitation events.

## 12.2 Server emit (Messaging Service)

After REST `POST .../messages` **COMMIT**:

```json
{
  "version": 1,
  "domain": "chat",
  "event": "message.new",
  "user_id": "<sender_factor_user_id>",
  "data": {
    "conversation_id": "...",
    "message_id": "...",
    "recipient_factor_user_ids": ["..."],
    "preview": "..."
  }
}
```

Exact shape **must match deployed server** (Phase 0).

## 12.3 Routing & offline

- **Targeted** delivery to recipient Factor ids; avoid global broadcast for private chat.
- **Offline users:** Message already in DB; on connect, **REST cursor fetch** `GET messages?after_id=` then dedupe WS events.
- **Multi-tab:** Same `factor_user_id` may have multiple connections—server should fan-out to all (verify externally).

## 12.4 Reconnect & deduplication

Client keeps **`last_message_id` per conversation**. On reconnect: register → fetch missed via REST → ignore WS events with `message_id <= last_known`.

## 12.5 Fallback (required)

```text
WS connected + registered → slow poll (e.g. 60s+) or none for active thread
WS disconnected → restore 8s/20s legacy polling behavior
```

## 12.6 Read receipts & typing (later phases)

- **Read:** explicit REST mark-read → emit `message.read` with `last_read_message_id`.
- **Typing/presence:** Phase 8; ephemeral WS only.

---

# 13. API Contract Plan (proposed only)

Base path follows CI style; adjust to deployment mount (e.g. `/messaging/api/v1` or `/api/v1/messaging`).

**Auth:** Same-origin session cookie or `X-Requested-With: XMLHttpRequest` with CI session; resolve **`factor_user_id`** server-side. Optional header `X-Brand-Id` if not inferred from HRMS context.

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/conversations` | List for current user (cursor/pagination) |
| POST | `/conversations` | Create direct or group |
| GET | `/conversations/{id}` | Metadata + member summary |
| GET | `/conversations/{id}/messages` | History (`?after_id=`, `?before_id=`, `limit`) — **does not mark read** |
| POST | `/conversations/{id}/messages` | Send message (+ multipart attachments) |
| POST | `/conversations/{id}/read` | Explicit mark read (`last_message_id`) |
| POST | `/conversations/{id}/members` | Add member (group) |
| POST | `/conversations/{id}/accept` | Accept invitation |
| POST | `/conversations/{id}/decline` | Decline invitation |
| GET | `/users/search` | Search addressable users by brand (returns **`factor_user_id`** + display fields) |
| GET | `/attachments/{id}` | Authorized download |
| POST | `/realtime/ws-ticket` | Optional: short-lived WS register secret (if WS requires token) |
| GET | `/health` | Service + DB check |

**Response envelope:** Align with existing HRMS JSON (`success`, `data`, `message`) for easier UI migration.

---

# 14. Phased Implementation Plan

## Phase 0 — Verification

| Item | Detail |
|------|--------|
| **Goal** | Confirm WS protocol, auth, and identity data quality |
| **Prerequisites** | Ops access to WS server docs/logs; DB read access |
| **Activities** | Run `employee_master_identity_audit.sql` read-only; capture WS register/send samples on staging; document actual packet schema |
| **Files** | None required in repo (external checklist only) |
| **DB** | None |
| **Acceptance** | Written protocol spec signed off; count of unmigratable HRMS users known |
| **Rollback** | N/A |
| **Risks** | WS docs mismatch production |

## Phase 1 — Messaging Database Foundation

| Item | Detail |
|------|--------|
| **Goal** | Create `messaging_db` schema (no HRMS cutover) |
| **Files** | New SQL migrations in dedicated folder (not `hrms_db`); `Config/Messaging_Database.php` |
| **DB** | New tables §10 |
| **Acceptance** | Migrations apply on empty DB; PHP 7.4 smoke connect |
| **Rollback** | Drop `messaging_db` |
| **Risks** | Wrong uniqueness on `direct_key` |

## Phase 2 — Messaging Core Backend

| Item | Detail |
|------|--------|
| **Goal** | REST CRUD + authz by `factor_user_id` + brand |
| **Files** | New controllers/models/services under e.g. `app/Controllers/Messaging/`, `app/Models/Messaging/`, routes file |
| **DB** | Write to `messaging_db` only |
| **Acceptance** | Postman/curl tests for send/list/read without HRMS UI |
| **Rollback** | Disable routes |
| **Risks** | Session → factor resolution bugs |

## Phase 3 — HRMS Data Migration

| Item | Detail |
|------|--------|
| **Goal** | One-way ETL legacy → `messaging_db` with report |
| **Files** | CLI command `spark messaging:migrate-hrms` (read-only source) |
| **DB** | Read `hrms_message_*`; write `messaging_*` + map table |
| **Acceptance** | Row counts match for migratable subset; skipped users report generated |
| **Rollback** | Truncate messaging tables; retain legacy untouched |
| **Risks** | Duplicate direct conversations if key wrong |

## Phase 4 — HRMS UI switches to Messaging API

| Item | Detail |
|------|--------|
| **Goal** | `messages.php` calls new API via adapter; feature flag |
| **Files** | `app/Views/Hrms/pages/messages.php`, optional thin `HRMSMessagesApiController` delegator |
| **DB** | None on `hrms_db` |
| **Acceptance** | Manual HRMS regression: direct, group, invite, attach, search |
| **Rollback** | Flag → legacy controller/model |
| **Risks** | Response shape drift |

## Phase 5 — WebSocket `message.new`

| Item | Detail |
|------|--------|
| **Goal** | Push notify on new message |
| **Files** | JS WS client module; Messaging Service emit client |
| **Prerequisites** | Phase 0 WS spec |
| **Acceptance** | User A → B online delivery <2s; REST still source of truth |
| **Rollback** | Disable WS client; polling unchanged |
| **Risks** | WS down should not break send |

## Phase 6 — Read/unread realtime

| Item | Detail |
|------|--------|
| **Goal** | Decouple GET history from mark-read; WS `message.read` |
| **Files** | `messages.php`, Messaging read endpoint, model |
| **Acceptance** | Opening thread without visible scroll does not zero unread; multi-tab sync |
| **Rollback** | Revert to legacy read coupling |
| **Risks** | Unread badge regressions |

## Phase 7 — Group/invitation realtime

| Item | Detail |
|------|--------|
| **Goal** | WS events for pending → active |
| **Files** | UI handlers, emit paths |
| **Acceptance** | Invite accept updates both clients without full reload |
| **Rollback** | Polling only |

## Phase 8 — Typing/presence

| Item | Detail |
|------|--------|
| **Goal** | Ephemeral WS events |
| **Files** | UI + optional rate limit |
| **Acceptance** | No DB writes for typing |
| **Rollback** | Hide UI |

## Phase 9 — Polling reduction

| Item | Detail |
|------|--------|
| **Goal** | 8s/20s → slower reconcile when WS healthy |
| **Files** | `messages.php` timers |
| **Acceptance** | WS off → automatic fast poll restore |
| **Rollback** | Restore constants 8000/20000 |

## Phase 10 — Legacy HRMS Messaging retirement

| Item | Detail |
|------|--------|
| **Goal** | Stop writes to `hrms_message_*`; archive |
| **Files** | Remove delegator; docs |
| **DB** | Legacy tables frozen (not dropped until policy allows) |
| **Acceptance** | No code path writes HRMS message tables |
| **Rollback** | Re-enable Phase 4 flag to legacy |
| **Risks** | Long-tail reports still querying old tables |

---

# 15. Testing Matrix

| Scenario | Expected |
|----------|----------|
| User A → User B online | REST persist; B gets WS `message.new`; UI updates |
| User B offline | Message in DB; B sees on next login via REST |
| Same user multiple tabs | All tabs update; read state consistent after explicit mark-read |
| Same user multiple devices | Same as multi-tab |
| Direct conversation | Stable `direct_key` on Factor ids; one thread per pair per brand |
| Group conversation | All members receive events |
| Unread count | Increments on send; decrements on mark-read only |
| Mark read | Does not happen on GET history alone (target behavior) |
| Attachment message | Upload via REST; download authorized; WS carries metadata only |
| Reconnect | Register + REST gap fill |
| Missed-event REST reconciliation | No duplicates in UI |
| Duplicate WS event | Ignored via `message_id` cursor |
| Unauthorized conversation access | 403 from Messaging API |
| Different brand access | 403/404; no cross-brand leak |
| User without `factor_user_id` | Cannot use central messaging; legacy or blocked with clear message |
| WebSocket unavailable | Send succeeds; polling fallback |
| Messaging API unavailable | Feature flag to legacy HRMS API |
| Legacy HRMS fallback | Full thread/send/read via `/hrms/messages/*` |

---

# 16. Security Review

| Topic | Requirement |
|-------|-------------|
| Sender identity | Set **`sender_factor_user_id`** only from authenticated session mapping—never from request body alone |
| Membership | Every read/write checks `(brand_id, conversation_id, factor_user_id)` |
| Brand isolation | All queries include `brand_id`; no cross-tenant joins |
| Attachments | Download via authorized endpoint; validate membership on `attachment_id` |
| Session / token | Prefer HTTP-only session for REST; WS ticket single-use short TTL if needed |
| Event spoofing | WS emit only from Messaging Service backend, not browser |
| Rate limits | Send, search, upload endpoints per user/IP |
| Message size | Cap body length (HRMS uses text + 15MB×8 files) |
| Logging | Log ids and errors; avoid full message body in production logs |

---

# 17. PHP 7.4.33 Compatibility

| Avoid (PHP 8+) | Use instead |
|----------------|-------------|
| Constructor property promotion | Explicit properties + assignment |
| `match` expressions | `switch` / if-else |
| Named arguments in new public APIs | Positional for internal consistency |
| Union types `int\|string` | Docblocks + validation |
| `str_contains()` | `strpos() !== false` |
| Attributes | Docblocks |
| `mixed` type hint | Untyped or specific types |

Messaging Service code should follow **`HRMSMessageModel`** / **`HRMSMessagesApiController`** patterns (`array()` syntax acceptable in existing code; new code may use `[]` as in current HRMS files).

---

# 18. Files Expected To Be Changed Later

| File | Why |
|------|-----|
| `app/Views/Hrms/pages/messages.php` | API URLs, WS client, mark-read, polling |
| `API/V1/HRMS/HRMSMessagesApiController.php` | Delegate to Messaging Service or retire |
| `app/Models/HRMS/HRMSMessageModel.php` | Legacy fallback or removal after Phase 10 |
| `app/Config/HRMS_Routes.php` | New routes or proxy |
| `HRMS_Assets/js/hrms.js` | Init endpoint / factor-based counts |
| `app/Models/HRMS/HRMSDashboardModel.php` | Unread source |
| `app/Controllers/HRMS/HRMSBaseController.php` | Expose `factor_user_id` to messaging client context (read-only helper) |
| `app/Services/HRMS/HRMSStorageService.php` | Optional alignment of message storage keys |

**Do not modify in planning audit.**

---

# 19. New Files Expected Later

| Proposed path | Purpose |
|---------------|---------|
| `app/Config/Messaging.php` | Feature flags, WS URL, limits |
| `app/Config/Messaging_Database.php` | `messaging_db` connection |
| `app/Config/Messaging_Routes.php` | REST routes |
| `app/Controllers/Messaging/MessagingApiController.php` | v1 REST |
| `app/Models/Messaging/*` | Conversations, messages, members |
| `app/Services/Messaging/MessagingAuthService.php` | Session → factor_user_id |
| `app/Services/Messaging/RealtimeEmitService.php` | WS publisher client |
| `app/Commands/MigrateHrmsMessages.php` | Phase 3 ETL |
| `HRMS_Assets/js/messaging-realtime.js` or inline module | WS + fallback |
| `writable/migrations/messaging/*.sql` | Schema (when authorized) |

---

# 20. Open Questions / Information Needed

1. **Deployed WebSocket server:** Source repo, protocol version, whether `domain`/`event` chat is enabled alongside IoT `action=` traffic, and how users are routed (requires infra team).
2. **WS authentication:** Is `token` validated today? Against which store (Factor DB, ERP, shared secret)?
3. **Messaging Service hosting:** Separate vhost vs module inside current CI app vs microservice process.
4. **`brand_id` in messaging:** Global brand id same as `hrms_users.brand_id` / ERP company id mapping for non-HRMS modules.
5. **Attachment storage canonical path** for central service: continue `brandKey` vs migrate to `users/{factor_user_id}/messaging/`.
6. **Announcements:** Remain HRMS-local permanently or fold into messaging service later?

---

# 21. Recommended First Implementation Step

**Manually perform Phase 0 verification:** With staging access, (1) run **`writable/sql/employee_master_identity_audit.sql`** read-only against production or staging clones to quantify **`factor_user_id` gaps**, and (2) connect a WS test client to **`ws://efactor.tech:33060`** and record the **actual** register/message packet schema and whether **`token` is required**—store results as an addendum to this plan before any schema or code work.

Do not start Phase 1 until both artifacts exist.

---

```text
AUDIT COMPLETE
[ ] Existing application code modified
[ ] Existing database modified
[ ] Dependencies installed
[ ] Routes modified
[ ] WebSocket server modified
[ ] HRMS Messages modified
[X] PLAN.md created/updated only
```
