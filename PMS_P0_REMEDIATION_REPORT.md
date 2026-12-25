# PMS_P0_REMEDIATION_REPORT.md

**Prompt:** 1 — Release Blockers (Security, Authorization, Documents, Message Targeting)  
**Date:** 2026-09-07  
**Mode:** Inspect → confirm → smallest safe fix → report → **STOP**  
**Runtime target:** PHP 7.4.33  
**SQL patches:** None  

---

## P0 verdict

**CODE PASS — FINAL LIVE ACCEPTANCE PENDING**

SEC-01 was narrowed after review so shared ERP `/files` assets keep working.  
DOC-01 and MSG-01 remain fixed. AUTH-01 static PASS.  
Live negative tests accumulate for **Prompt 6 Final Release Acceptance**.

---

## Summary of defects

| ID | Confirmed? | Severity | Status |
|----|------------|----------|--------|
| SEC-01 | YES | P0 | Fixed (**narrowed** — PMS `/pms` only; shared `/files` restored) |
| AUTH-01 | No bypass found | — | Verified static PASS; **LIVE ROLE MATRIX TEST REQUIRED** |
| DOC-01 | YES | P0 | Fixed |
| MSG-01 | YES | P0 | Fixed |

---

## SEC-01 — Deployment and file exposure

### Defect confirmed

On AMPPS/Windows, `PMS_Storage::root()` resolves to `{DOCUMENT_ROOT}/files`.  
Documents / comment attachments / settings images are stored as:

`files/users/{factor_user_id}/pms/...`

That path was **web-reachable** without PMS-specific protection.  
Message attachments already use `storePrivateUploadedFile()` outside the web root (good).

### Follow-up review (required before accepting Prompt 1)

**Finding:** `/files` is a **shared ERP tree**, not PMS-only.

Evidence:

- Direct ERP URLs such as `base_url("files/brand_logo/...")` and `/var/www/html/files/brand_logo/`
- Shared directories under `files/`: `brand_logo`, `profile_images`, `hrms`, `messages`, `signin-images`, `timeline_files`, …
- Shared per-user tree: `files/users/{id}/hrms/...`, `inventory/...`, `finance/...`, `pms/...`

Initial Prompt 1 remediation placed **deny-all** on `files/.htaccess` and `files/users/.htaccess`. That was **too broad** and would break intentional shared ERP static assets (including brand logos used across the ERP).

PMS shell profile photo / company logo already use **controller routes**:

- `project-management/settings/profile/photo/view`
- `project-management/settings/company/logo/view`

So identity media does not depend on direct `/files/...` URLs for PMS rendering — but other ERP modules do.

### Final SEC-01 decision

| Path | Policy |
|------|--------|
| `files/` (shared root) | **Allow** static assets; `-Indexes`; **deny script execution only** |
| `files/users/` (shared modules) | **Allow** hrms/inventory/finance/etc.; rewrite **forbid** only `.../pms/...` |
| `files/users/{id}/pms/` | **Deny all** direct HTTP (controller download only); auto-seeded `.htaccess` |
| Message attachments | Remain **private** outside web root |
| `writable/` + `writable/uploads/` | Keep **deny-all** (not a shared public asset tree) |

### Fix applied (final)

1. Replaced blanket deny on `files/.htaccess` with index/script hardening only.  
2. Replaced blanket deny on `files/users/.htaccess` with rewrite: `RewriteRule (^|/)pms(/|$) - [F,L]` plus script hardening.  
3. `ProjectManagementStorageService::ensureDirectory()` now writes a deny-all `.htaccess` into each `users/{id}/pms/` tree (defense in depth).  
4. Seeded `.htaccess` into existing local `files/users/*/pms/` directories found on this machine.  
5. Left `writable/.htaccess` and `writable/uploads/.htaccess` as deny-all.

Canonical PMS storage path unchanged: `users/{factor_user_id}/pms/...`  
Authorized document/preview/download still via PMS API + path jail.

### Tests run (static)

| Test | Result |
|------|--------|
| Shared `files/brand_logo` remains listable/servable by policy | PASS (no deny-all on shared root) |
| Direct `/files/users/*/pms/...` forbidden by rewrite + local deny | Logic PASS; **live HTTP still required** |
| PMS identity media via controller routes | Code PASS |
| Path jail rejects `..` | PASS (existing) |
| Message private root outside web root | PASS (existing) |

### Remaining live verification (Prompt 6)

1. `GET /files/brand_logo/<known-file>` still renders (ERP shared asset)  
2. PMS shell sidebar logo + topbar photo via controller view routes  
3. Anonymous `GET /files/users/.../pms/...` → 403  
4. Non-member / cross-brand document download API → 403/404  

---

## AUTH-01 — Permission ceilings and aggregate readers

### Defect confirmed?

**No confirmed P0 bypass** under static inspection.

### Evidence reviewed

- `getDashboardProjectScope()` — portfolio only with manage/settings/dashboard.portfolio; otherwise membership/owner scoped  
- `getWorkItems()` — requires `work_items.view` + `canProject` / readable project ids  
- `getDocuments()` — `getReadableProjectIds()` + controller `documents.view`  
- `getBoard()` — uses scoped work items + project detail gate  
- `getProjectDetail()` — `canProject(..., 'project.view')`  
- Messaging — `canAccessThread()` membership/channel source checks  
- ERP identity remains source of auth (no separate PMS login route found)

### Fix applied

None (no confirmed defect). Permissions were **not** broadened.

### Remaining live verification

**LIVE ROLE MATRIX TEST REQUIRED** for Administrator / Project Manager / Member / Viewer / removed / unrelated-project / second-company against:

- project detail URL  
- documents download  
- board/data aggregates  
- messages thread by id  

---

## DOC-01 — Document commit/cleanup safety

### Defect confirmed

1. **Controller** deleted uploaded bytes on *any* exception / failed result after `storeIncomingDocumentFile`, including cases where the DB row was already inserted.  
2. **`createDocumentVersion`** committed, then if `getDocumentDetail()` threw, the catch returned `fail` → controller deleted **committed** bytes.  
3. Same pattern risk on comment/message attachment cleanup.

### Root cause

Cleanup treated “response enrichment failure” as “upload never committed.”

### Fix applied

**Model** (`ProjectManagementModel.php`):

- `createDocument` / `createDocumentVersion` — post-commit detail enrichment is try/catch; always return success after commit with minimal document payload fallback  
- Added `documentStorageReferenceExists()` / `commentAttachmentStorageReferenceExists()`

**Messaging model:**

- `createAttachment` — thread enrichment failure no longer fails a committed attachment  
- Added `messageAttachmentStorageReferenceExists()`

**Controllers:**

- Cleanup only when storage reference is **not** present in DB (`cleanupUncommittedDocumentUpload`, comment + message equivalents)

### Tests run (static / logic)

| Scenario | Expected | Status |
|----------|----------|--------|
| Pre-commit validation fail | File cleaned | Logic PASS |
| Insert fail (`success=false`) | File cleaned | Logic PASS |
| Commit success + detail enrichment failure | File **kept**, success returned | Code PASS |
| Version commit then enrichment throw | File **kept** | Code PASS |
| Live before/after-commit failure injection | — | **Remaining live** |

### SQL patches

None.

---

## MSG-01 — Conversation targeting race

### Defect confirmed

`messages.php` set `state.activeThread` from out-of-order responses without generation tokens:

- `openThread` (stale A overwrote B)  
- `send` / `uploadFiles` (response applied after switch)  
- `silentRefreshActiveThread` / `searchThread`  
- pin/reaction/edit/delete/collaboration actions  

### Root cause

Selected thread id updated immediately, but async responses applied without checking `activeThreadId` + load generation.

### Fix applied

In `app/Views/ProjectManagement/pages/messages.php`:

- `threadLoadGeneration` on state  
- `isCurrentThreadRequest()` / `applyThreadIfCurrent()`  
- Guards on open, send (captures target thread id at click), uploadFiles, poll, search, and mutation responses  

Send target remains the thread id captured at send time (= visible selection at click). UI updates apply only if that conversation is still selected.

### Tests run (static)

| Scenario | Status |
|----------|--------|
| Generation increments on each `openThread` | Code PASS |
| Stale open response ignored | Code PASS |
| Send uses captured `targetThreadId` | Code PASS |
| Poll/search ignore mismatched thread | Code PASS |
| Rapid A/B switch + send during switch | **Live required** |
| Search jump / context jump | **Live required** |

---

## Changed files

| File | Change |
|------|--------|
| `files/.htaccess` | Shared root: `-Indexes` + script block only (**not** deny-all) |
| `files/users/.htaccess` | Shared users tree: forbid `.../pms/...` only + script block |
| `files/users/*/pms/.htaccess` | Deny-all under PMS trees (seeded + auto-written) |
| `writable/.htaccess` | Deny-all |
| `writable/uploads/.htaccess` | Deny-all |
| `app/Services/ProjectManagement/ProjectManagementStorageService.php` | Seed deny-all `.htaccess` under each `users/{id}/pms/` |
| `app/Models/ProjectManagement/ProjectManagementModel.php` | DOC-01 commit/enrichment + storage existence helpers |
| `app/Models/ProjectManagement/ProjectManagementMessagingModel.php` | Attachment post-commit safety + existence helper |
| `API/V1/ProjectManagement/ProjectManagementApiController.php` | Uncommitted-only cleanup for documents/comments |
| `API/V1/ProjectManagement/ProjectManagementMessagesApiController.php` | Uncommitted-only cleanup for message attachments |
| `app/Views/ProjectManagement/pages/messages.php` | MSG-01 generation/token guards |

## SQL patches

**None.**

---

## Remaining live verification (Prompt 6 Final Release Acceptance)

1. **SEC-01** shared `files/brand_logo` still serves; anonymous `.../pms/...` → 403; cross-brand/non-member download API  
2. **SEC-01** PMS shell profile photo + company logo via controller view routes  
3. **DOC-01** inject post-commit detail failure; confirm bytes retained and DB row intact  
4. **DOC-01** pre-commit DB fail; confirm orphan file cleaned  
5. **MSG-01** rapid A↔B switch, send during switch, poll during switch, search/context jump  
6. **AUTH-01** **LIVE ROLE MATRIX TEST REQUIRED** on aggregates and direct URLs  

---

## Stop

Prompt 1 **CODE PASS — FINAL LIVE ACCEPTANCE PENDING**.  
SEC-01 scope corrected; shared `/files` assets preserved.  
**Do not start Prompt 2** until explicitly approved.
