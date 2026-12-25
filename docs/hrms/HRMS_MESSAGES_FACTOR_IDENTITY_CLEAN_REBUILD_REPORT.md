# HRMS Messages — Clean Factor Identity Rebuild

**Date:** 2026-09-16  
**Scope:** Rebuild messaging tables + simplify app code to Factor-only identity  
**Not in scope:** WebSocket, `messaging_db`, polling changes, unrelated HRMS tables

---

## 1. Changed files

| File | Action |
|------|--------|
| `writable/sql/hrms_messages_factor_identity_clean_rebuild.sql` | **New** — drop/recreate 4 messaging tables |
| `writable/sql/hrms_messages_factor_identity_migration.sql` | **Deleted** — transitional dual-ID migration removed |
| `app/Models/HRMS/HRMSMessageModel.php` | **Rewritten** — Factor-only, no dual-ID / schema probes |
| `API/V1/HRMS/HRMSMessagesApiController.php` | **Simplified** — Factor actor only |
| `app/Controllers/HRMS/HRMSBaseController.php` | `getHrmsFactorUserId()` from `hrms_users.factor_user_id` only |
| `app/Models/HRMS/HRMSBaseModel.php` | Still selects `factor_user_id` in HRMS user resolve (unchanged this pass) |
| `app/Models/HRMS/HRMSDashboardModel.php` | Unread badge uses `factor_user_id` only |
| `app/Views/Hrms/pages/messages.php` | Factor id as `currentUserId` / compose payloads |
| `docs/hrms/HRMS_MESSAGES_FACTOR_IDENTITY_REFACTOR_REPORT.md` | Replaced by this document’s content (see below) |

**WebSocket:** no changes.  
**Routes:** unchanged.  
**`hrms_users` and all other HRMS tables:** not modified by SQL.

---

## 2. Final four-table schema

### `hrms_message_threads`
- `id`, `brand_id`, `thread_type`, `direct_key` (Factor `min:max`, NULL for groups)
- `title`, `created_by_factor_user_id`, `last_message_*`, `status`, timestamps
- `UNIQUE (brand_id, direct_key)`

### `hrms_message_thread_members`
- `id`, `brand_id`, `thread_id`, **`factor_user_id`**
- `member_role`, read/unread fields, `is_archived`, `is_muted`, `status`, `joined_at`, timestamps
- `UNIQUE (thread_id, factor_user_id)`
- **No** `user_id` / local HRMS id column

### `hrms_messages`
- `id`, `brand_id`, `thread_id`, **`sender_factor_user_id`**
- `message_type`, `body`, attachments flags, soft-delete, timestamps
- **No** `sender_id`

### `hrms_message_attachments`
- `id`, `brand_id`, `thread_id`, `message_id`, **`uploaded_by_factor_user_id`**
- file metadata / paths (storage service unchanged)
- **No** `uploaded_by_user_id`

---

## 3. SQL script path

```text
writable/sql/hrms_messages_factor_identity_clean_rebuild.sql
```

---

## 4. Exact SQL command / order

```sql
-- 1. Optional backup
-- mysqldump ... hrms_db > hrms_db_backup.sql

-- 2. Select database
USE `hrms_db`;

-- 3. Run the full script (WARNING: deletes messaging test data)
SOURCE writable/sql/hrms_messages_factor_identity_clean_rebuild.sql;
-- Or paste/execute the file contents in your MySQL client.
```

Order inside the script:

1. `SET FOREIGN_KEY_CHECKS = 0`
2. `DROP` attachments → messages → members → threads
3. `SET FOREIGN_KEY_CHECKS = 1`
4. `CREATE` the four tables
5. Smoke `SHOW COLUMNS` / `COUNT(*)`

**SQL executed on local `hrms_db` (2026-09-16):** tables empty and Factor-only columns confirmed.

---

## 5. Tests performed

| Test | Result |
|------|--------|
| `php -l` on MessageModel, API controller, BaseController, DashboardModel | **Pass** |
| Live DB rebuild via clean SQL | **Pass** — 4 tables recreated; row counts 0 |
| Schema smoke (`SHOW COLUMNS`) | **Pass** — Factor columns only (`factor_user_id` / `sender_factor_user_id` / `uploaded_by_factor_user_id` / `created_by_factor_user_id`) |
| Browser E2E Messages UI | **Pending manual QA** (use Factor-linked accounts) |

### Manual checklist after running SQL

```text
[ ] Messages page opens
[ ] User search works; only Factor-linked users appear
[ ] Direct chat A→B and B→A same thread (direct_key)
[ ] Group create + invite accept/decline
[ ] Send text + attachments
[ ] Thread list + history + unread + dashboard badge
[ ] Brand isolation
[ ] Employees without factor_user_id cannot message / are not searchable
```

---

## 6. Remaining use of HRMS-local IDs inside Messaging

| Location | Why |
|----------|-----|
| Profile photo joins `hrms_user_settings.user_id = hrms_users.id` | Settings table still keys by local employee PK; display-only join |
| `getHrmsUserId()` elsewhere in HRMS | Unchanged for non-messaging modules |

**Messaging tables and messaging authorization paths do not store or filter on `hrms_users.id`.**

API still accepts legacy request aliases `target_user_id` / `member_ids` but treats values as **Factor IDs**.

---

## 7. Employees that cannot message

Any `hrms_users` row where:

```text
factor_user_id IS NULL OR factor_user_id <= 0
```

- Excluded from messaging search  
- Cannot start/send as current user (`getHrmsFactorUserId()` returns 0 → 403)  
- No fake IDs invented  

**Active users currently missing `factor_user_id` (8):** all Exit Fixture test accounts — ids `429–432`, `444–447` (`Exit Fixture PRIMARY/RECIPIENT/APPROVER/DECOY`). All other active users (26) are Factor-linked.  

---

## 8. WebSocket confirmation

**No WebSocket code was added or modified.**  
Polling timers (8s / 20s / 45s) unchanged.

---

## Identity rules (locked)

```text
Messaging identity = hrms_users.factor_user_id = factor_db2.users.id

NOT used for messaging:
  hrms_users.id
  hrms_users.external_user_id
  erp_users.id
```

`getHrmsUserId()` still means local HRMS PK for other modules.  
`getHrmsFactorUserId()` returns only `hrms_users.factor_user_id` (0 if unlinked).

---

## Next phase (not started)

```text
HRMS Messages Realtime Phase 1
  → ws://efactor.tech:33060
  → register/listen with factor_user_id
  → REST persist + WS notify
  → polling remains fallback
```
