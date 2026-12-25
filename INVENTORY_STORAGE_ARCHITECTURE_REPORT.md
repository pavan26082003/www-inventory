# Inventory File Storage Architecture

**Status:** Canonical (corrected ownership model)  
**Date:** 2026-08-26  

This document is the authoritative Inventory physical-file convention.  
It **replaces** any earlier draft that proposed:

```text
brands/{brand_id}/inventory/...
/files/brands/{brand_id}/inventory/...
```

That brand-folder model is **rejected**. Do not implement it. Do not leave it as an alternate convention.

---

## 1. Ownership correction (mandatory)

| Concern | Rule |
|---|---|
| Physical folder owner | Authenticated uploader’s shared **`factor_user_id`** |
| Path shape | `users/{factor_user_id}/inventory/...` |
| `brand_id` in filesystem path | **Forbidden** |
| Browser-supplied `factor_user_id` | **Never trusted** |
| Business record link | Required in DB metadata (`linked_entity_*` / existing FK columns) |
| Read/download auth | Inventory permissions (not “uploader folder only”) |

Inventory follows the **same user-owned physical convention as HRMS**:

```text
/var/www/html/files/users/{factor_user_id}/hrms/...
/var/www/html/files/users/{factor_user_id}/inventory/...
```

---

## 2. Final target filesystem

Production root (`INVENTORY_STORAGE_ROOT`, default `/var/www/html/files`):

```text
/var/www/html/files/
└── users/
    ├── {factor_user_id}/
    │   ├── hrms/
    │   │   └── ...
    │   └── inventory/
    │       ├── items/{item_id}/...
    │       ├── receiving/{receipt_id}/...
    │       ├── dispatch/{dispatch_id}/pod/...
    │       ├── transfers/{transfer_id}/...
    │       ├── returns/{return_id}/...
    │       ├── stock-adjustments/{adjustment_id}/...
    │       ├── audits/{audit_id}/...
    │       └── other/...
    └── {another_factor_user_id}/
        └── ...
```

### Example — POD

```text
Uploader factor_user_id = 1002
dispatch_id = 984
type = pod
file = pod_001.jpg
```

| Layer | Value |
|---|---|
| Relative (DB) | `users/1002/inventory/dispatch/984/pod/pod_001.jpg` |
| Absolute | `/var/www/html/files/users/1002/inventory/dispatch/984/pod/pod_001.jpg` |

Meaning:

- **Physical ownership:** uploaded by factor user 1002  
- **Business ownership:** belongs to dispatch 984  
- **Type:** POD  

---

## 3. Uploader identity resolution

Correct:

```text
authenticated ERP / eFactor session
        → server resolves factor_user_id
        → users/{factor_user_id}/inventory/...
```

Incorrect:

```text
POST/GET factor_user_id=1002
        → trust browser value
```

Do **not** use as the physical folder id:

- `hrms_users.id`
- Inventory-internal user ids
- session-only numeric ids from query string
- email / employee code / username
- `brand_id`

### Code hooks

| Piece | Path |
|---|---|
| Config | `app/Config/Inventory_Storage.php` (`INVENTORY_STORAGE_ROOT`) |
| Service | `app/Services/Inventory/InventoryStorageService.php` |
| Factor id resolver | `InventoryBaseController::resolveAuthenticatedFactorUserId()` |
| Storage accessor | `InventoryBaseController::inventoryStorageService()` |

`resolveAuthenticatedFactorUserId()` uses the authenticated `login_user->id` only (plus controlled development fallback). It never reads `factor_user_id` from the request body/query.

`InventoryStorageService::brandKey()` **throws** — brand Inventory trees are unsupported.

---

## 4. Physical vs business ownership

```text
PHYSICAL OWNERSHIP     who uploaded the file     → users/{factor_user_id}/...
BUSINESS OWNERSHIP     which Inventory record    → entity FK / linked_entity_*
AUTHORIZATION          who may read/download     → Inventory permissions
```

Examples of business links:

| File | Link |
|---|---|
| Receiving document | `receipt_id` / receiving entity |
| POD | `dispatch_id` |
| Item image | `item_id` |
| Return evidence | `return_id` |
| Transfer document | `transfer_id` |
| Stock-adjustment evidence | `adjustment_id` |
| Audit evidence | `audit_id` |

A warehouse manager who did not upload the POD may still view it when Inventory authorization allows it.

---

## 5. Access control

- Do **not** expose `/files/users/...` as unrestricted public URLs.
- New Inventory trees get Apache deny `.htaccess` on directory create.
- All downloads/streams must go through authenticated Inventory APIs with permission checks.
- Uploader folder is for ownership/audit layout only — not the sole ACL.

---

## 6. Database metadata

Prefer existing Inventory schema first.

Current example: `inventory_delivery_proofs`

| Column | Notes |
|---|---|
| `proof_value` | Can hold relative path / proof payload |
| `document_id` | DMS link when applicable |
| `uploaded_by_user_id` | Existing semantics (ERP/main user) — **do not blindly rewrite history** |
| `dispatch_id` / `reference_*` | Business link |

Where a distinct factor id is required for new writes, add only a minimal incremental column:

```text
uploaded_by_factor_user_id
```

Suggested metadata (store when writing new uploads; reuse equivalents if already present):

```text
relative_path
original_filename
stored_filename
mime_type
file_size
uploaded_by_factor_user_id
created_at / uploaded_at
linked_entity_type
linked_entity_id
dms_document_id (if applicable)
```

No bulk schema rewrite in this correction pass.

---

## 7. Storage root

```env
INVENTORY_STORAGE_ROOT=/var/www/html/files
```

Local Ampps / Windows fallback (when env unset):

```text
{DOCUMENT_ROOT|FCPATH}/files
```

Resolution:

```text
absolute = INVENTORY_STORAGE_ROOT + '/' + relative_key
```

Relative keys must **not** embed `brand_id`.

Legacy keys that begin with `files/` are accepted when resolving (`files/users/...` → `users/...` under the root).

---

## 8. Explicitly removed / forbidden conventions

| Forbidden | Replacement |
|---|---|
| `brands/{brand_id}/inventory/...` | `users/{factor_user_id}/inventory/...` |
| `/files/brands/{brand_id}/inventory/...` | `/files/users/{factor_user_id}/inventory/...` |
| Trusting client `factor_user_id` | Server session resolution only |
| Public deep-links to `/files/users/.../inventory/...` | Auth-gated Inventory download/stream |

There must be **one** Inventory physical convention — user-owned — not two competing trees.

---

## 9. Domain map (service constants)

| Domain folder | Typical entity |
|---|---|
| `items` | `item_id` |
| `receiving` | inbound / receipt id |
| `dispatch` | `dispatch_id` (POD, photos, docs) |
| `transfers` | transfer id |
| `returns` | return id |
| `stock-adjustments` | adjustment id |
| `audits` | audit id |
| `other` | fallback |

Builder:

```php
$storage = new \App\Services\Inventory\InventoryStorageService();
$key = $storage->uploaderKey(1002, 'dispatch', 984, 'pod', 'pod_001.jpg');
// users/1002/inventory/dispatch/984/pod/pod_001.jpg
$abs = $storage->absolutePath($key);
```

---

## 10. Current upload readiness (audit)

| Area | Status |
|---|---|
| POD UI | Capture UX present; file upload “not wired up yet” |
| `inventory_delivery_proofs` | Metadata table exists; path storage via `proof_value` |
| Central storage config/service | **Added** (this correction) |
| Callers storing binaries under brand paths | **None found** in active Inventory code |
| Prior brand-based Inventory storage plan | **Superseded** by this document |

When POD / receiving / return upload endpoints are implemented, they **must** call `InventoryStorageService::storeUploadedFile()` with `resolveAuthenticatedFactorUserId()`.

---

## 11. Linux setup (manual)

```bash
sudo mkdir -p /var/www/html/files/users
sudo chown -R www-data:www-data /var/www/html/files
sudo chmod -R 775 /var/www/html/files
```

Do **not** create `files/brands/.../inventory` for Inventory uploads.

---

## 12. Verification examples

With root `/var/www/html/files` and factor user `1002`:

```text
Key:  users/1002/inventory/dispatch/984/pod/pod_001.jpg
Abs:  /var/www/html/files/users/1002/inventory/dispatch/984/pod/pod_001.jpg

Key:  users/1002/inventory/items/55/image/item_....jpg
Abs:  /var/www/html/files/users/1002/inventory/items/55/image/item_....jpg
```

Local Ampps: root resolves to project `files` unless `INVENTORY_STORAGE_ROOT` is set.

Probe:

```bash
php -r "require 'app/Config/Inventory_Storage.php'; require 'app/Services/Inventory/InventoryStorageService.php'; $s=new App\\Services\\Inventory\\InventoryStorageService(); echo $s->root().PHP_EOL; echo $s->uploaderKey(1002,'dispatch',984,'pod','pod_001.jpg').PHP_EOL;"
```

---

## 13. Changed files (this correction)

- `app/Config/Inventory_Storage.php` — **new**
- `app/Services/Inventory/InventoryStorageService.php` — **new** (user-owned only; `brandKey` throws)
- `app/Controllers/Inventory/InventoryBaseController.php` — `resolveAuthenticatedFactorUserId()`, `inventoryStorageService()`
- `INVENTORY_STORAGE_ARCHITECTURE_REPORT.md` — **this file** (canonical plan)

---

## 14. Goal summary

```text
One user-oriented ERP storage convention
+ module separation (hrms/ vs inventory/)
+ business-record linking
+ portable relative paths
+ secure server-side access
```

**Not:** brand-partitioned Inventory binaries.  
**Yes:** `users/{factor_user_id}/inventory/...` only.
