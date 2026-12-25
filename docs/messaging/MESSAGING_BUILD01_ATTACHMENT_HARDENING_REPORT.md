# Central Messaging Attachment Hardening + Build 01 Stabilization Report

Date: 2026-09-21  
Scope: Central Messaging Build 01 attachments and directly related HRMS Messages integration  
Runtime target: PHP 7.4.33, CodeIgniter 4, MySQL, Vanilla JavaScript  
Canonical identity: `factor_user_id`  
Messaging database: `messaging_db`

## Outcome

Attachment support was implemented and hardened without changing the central identity model, REST-first persistence, WebSocket protocol version, legacy HRMS rollback backend, or database schema.

Supported combinations:

- text only;
- one attachment without text;
- text with one attachment;
- multiple attachments with text;
- multiple attachments without text.

Whitespace-only text with no valid attachment is rejected. Whitespace-only text with valid attachments is normalized to an attachment-only message.

## Defects fixed

1. Upload validation trusted the browser-reported MIME type. Validation now uses server-side Fileinfo detection, an extension-to-MIME allowlist, `getimagesize()` for images, and OpenXML container checks for DOCX/XLSX.
2. Attachment configuration was duplicated in the API controller. Limits and type rules now live in `app/Config/Messaging/Storage.php`.
3. New metadata stored a browser-style `files/...` value. New rows store a private storage key; public filesystem locations are not returned in message payloads.
4. Storage used year/month folders instead of the approved Factor-owned conversation path. New files use `users/{factor_user_id}/messaging/conversations/{conversation_id}/`.
5. Same-brand non-members and unknown attachments both received 404. The access resolver now distinguishes unknown/other-brand targets (404) from known same-brand non-member access (403).
6. Download access did not check whether the parent message was soft-deleted. Deleted-message attachments now resolve as unavailable (404), while physical files remain retained for audit/recovery.
7. Realtime send metadata omitted attachments. The committed attachment IDs and safe metadata are now added to `realtime_notify` and passed into protocol-v1 `message.send`.
8. Attachment-only realtime previews were generic and sometimes lacked useful context. One validated image uses `Photo: {name}` and multiple files use `{count} attachments`.
9. HRMS rendered only generic document cards. Validated JPG/JPEG/PNG/WebP files now render through the authenticated inline endpoint; documents retain safe file cards.
10. Attachment original filenames were not searchable. In-thread search now safely includes attachment metadata while excluding deleted messages.
11. Storage errors could expose absolute server paths in exception text. Storage exceptions are now generic to users; detailed failures remain server-log concerns.

## Files created

- `app/Services/Messaging/MessagingAttachmentService.php` — centralized server-side content validation, original-name normalization, stored-name generation, image eligibility, and OpenXML checks.
- `tests/messaging/run_attachment_hardening.php` — disposable Factor 177/240 integration suite with database/filesystem cleanup.
- `tests/messaging/check_inline_js.js` — repeatable syntax compilation for HRMS Messages inline JavaScript.
- `docs/messaging/MESSAGING_BUILD01_ATTACHMENT_HARDENING_REPORT.md` — this report.

## Files modified

- `app/Config/Messaging/Storage.php` — canonical file limits, extension/MIME mapping, image types, filename length.
- `app/Services/Messaging/MessagingStorageService.php` — Factor-owned conversation path, private storage keys, safe containment, Apache direct-access guard, generic errors.
- `app/Models/Messaging/MessageModel.php` — committed attachment metadata, safe response mapping, membership-aware attachment access, deleted-message policy, previews, filename search.
- `API/V1/Messaging/MessagingApiController.php` — centralized validation, validate-all-before-write flow, private metadata keys, cleanup, authenticated inline/download behavior, realtime metadata.
- `app/Config/Messaging/Routes.php` — added plural authenticated attachment route while preserving the existing singular route.
- `app/Views/Hrms/pages/messages.php` — authenticated plural endpoint, image previews, safe document metadata, attachment-aware realtime publish and previews.

`Messaging_Assets/js/messaging-realtime.js` was reviewed and syntax-tested but did not require modification; it already transports metadata-only attachment arrays and does not send file bytes.

## Database and SQL

Database changes: none.

The actual `msg_message_attachments` columns were used as-is:

`id`, `brand_id`, `thread_id`, `message_id`, `uploaded_by_factor_user_id`, `original_name`, `stored_name`, `file_path`, `mime_type`, `extension`, `size_bytes`, `created_at`.

`file_path` now contains a private, root-relative storage key for new uploads. The resolver remains backward-compatible with earlier `files/...` values. No migration SQL is required.

## Storage strategy

New file path:

```text
{MESSAGING_STORAGE_ROOT}/users/{factor_user_id}/messaging/conversations/{conversation_id}/{random-name}.{extension}
```

Example:

```text
/var/www/html/files/users/177/messaging/conversations/42/4dd0...e91.png
```

Ownership is derived only from the authenticated actor’s `factor_user_id`. Browser-supplied sender IDs and HRMS-local IDs are not used.

Physical names are 48 random hexadecimal characters plus the validated extension. The normalized original name is metadata only and is escaped before HTML rendering.

When storage is below a public Apache document root, the service creates a deny rule in the Factor user’s `messaging` directory. All supported UI access goes through the authenticated API. Nginx deployments must add an equivalent deny rule; see Server requirements.

## Attachment API routes

Preferred route:

```text
GET /api/v1/messaging/attachments/{id}
GET /api/v1/messaging/attachments/{id}?inline=1
```

Compatibility route retained:

```text
GET /api/v1/messaging/attachment/{id}
```

Access checks are: authenticated Factor identity → actor brand → attachment/message relationship → active conversation membership → deleted-message policy → contained physical file.

- Unknown or other-brand attachment: 404.
- Known same-brand attachment requested by a non-member: 403.
- Attachment belonging to a deleted message: 404.
- Missing physical file: 404.

Only validated JPG/JPEG/PNG/WebP content can use inline mode. Other files are downloads with `X-Content-Type-Options: nosniff` and private/no-store caching.

## Limits and allowed types

- Maximum files per message: 8.
- Maximum size per file: 15 MiB (`15,728,640` bytes).
- Extensions: JPG, JPEG, PNG, WebP, PDF, DOC, DOCX, XLS, XLSX, CSV, TXT.
- MIME types are matched to the selected extension using server-side Fileinfo.
- Images must also pass `getimagesize()` and exact safe image MIME matching.
- DOCX/XLSX must be ZIP/OpenXML containers containing `[Content_Types].xml` and the expected Word/Excel entry.
- SVG, HTML, JavaScript, PHP, executables, empty files, renamed content, and mismatched extension/MIME combinations are rejected.

## Transaction and cleanup behavior

The API performs:

1. session identity resolution;
2. brand/conversation/member/send authorization;
3. upload count and server-content validation for every file;
4. contained physical file writes;
5. model transaction for message, attachment metadata, conversation preview, and member unread/read state;
6. commit;
7. response and metadata-only realtime publish.

If validation or a physical write fails, already-written files from that request are removed and no message is created. If the database operation or commit fails after files were written, the controller removes every file recorded for that request. The model rolls back its database transaction. Stored files are resolved and deleted only through root-containment checks.

## Realtime representation

No binary or base64 file data is sent through WebSocket. After REST commit, metadata is additive to the existing payload:

```json
{
  "conversation_id": "42",
  "message_id": "501",
  "message_type": "attachment",
  "message": "",
  "attachments": [
    {
      "id": 91,
      "name": "screenshot.png",
      "original_name": "screenshot.png",
      "mime_type": "image/png",
      "extension": "png",
      "size": 183421,
      "size_bytes": 183421,
      "is_image": true
    }
  ]
}
```

Storage paths and generated physical names are not included. Existing message-ID dedupe, sender echo dedupe, ACK tracking, authorized unknown-conversation reconciliation, and reconnect reconciliation remain in place.

## Delete behavior

Soft deletion retains the physical file and database attachment metadata for audit/recovery. Normal message history returns “This message was deleted” with no attachment list. The authenticated endpoint returns 404 for the deleted message’s attachments.

## Validation results

Local CLI environment:

- PHP: 8.2.31.
- Node.js: 24.20.0.
- Fileinfo: available.
- `getimagesize()`: available.
- ZipArchive: unavailable; the safe OpenXML central-directory fallback is active.
- Exact PHP 7.4.33 runtime: not installed, therefore exact 7.4 execution was NOT RUN.

PHP checks:

- All eight changed PHP/PHP-view files linted successfully.
- Compatibility scan found none of: `match`, enums, attributes, nullsafe operator, union types, readonly properties, or constructor property promotion.
- Central Build 01 structural audit: 73 PASS, 0 FAIL.

The older direct-conversation integration fixture was not used for final acceptance because its safety guard detected an existing real 177:240 direct conversation and refused to alter it. The attachment suite instead created a uniquely named disposable group conversation, so no existing conversation was mutated.

JavaScript checks:

- `Messaging_Assets/js/messaging-realtime.js`: `node --check` PASS.
- HRMS Messages inline JavaScript: 3 script blocks compiled, 3 PASS, 0 FAIL.
- Attachment publishing remains REST-first; only safe metadata is passed to realtime.

## QA matrix

| Scenario | Result | Evidence/limitation |
|---|---|---|
| A. Text only | PASS | Disposable database integration |
| B. Image only | PASS | PNG server validation, message + metadata |
| C. PDF only | PASS | PDF server validation, message + metadata |
| D. Text + image | PASS | Disposable database integration |
| E. Text + PDF | PASS | Disposable database integration |
| F. Multiple attachments with text | PASS | Mixed PNG + PDF |
| G. Multiple attachments without text | PASS | Mixed PNG + PDF; empty body |
| H. Whitespace only, no files | PASS | Rejected by model |
| I. Prohibited extension | PASS | PHP rejected; renamed fake image and fake Office file also rejected |
| J. Oversized file | PASS | 15 MiB + 1 byte rejected |
| K. Non-member access | PASS | Same-brand attachment found but authorization false (403 controller path) |
| L. Another-brand access | PASS | Not found in actor brand (404 controller path) |
| M. Survives refresh/history reload | PASS | Eight attachment rows reloaded from `messaging_db` |
| N. Realtime metadata | PASS | Committed safe attachment array returned and wired to protocol publisher |
| O. Sender duplicate prevention | PASS (code path) | Existing message-ID seen guard retained; external WS live run unavailable |
| P. Recipient polling/reconcile duplicate prevention | PASS (code path) | Existing remembered-ID guard retained; external WS live run unavailable |
| Q. DB failure removes file | PASS (fault-path verification) | Both failure cleanup branches present; contained deletion executed successfully |
| R. Failed upload creates no message | PASS | Message count unchanged after validation failures |
| S. Deleted message hides attachment | PASS | History hidden + access marked deleted; physical file retained until fixture cleanup |
| T. Attachment-only preview | PASS | `2 attachments` saved to conversation preview |

Additional checks:

- Factor-owned path: PASS.
- Direct-access Apache guard creation: PASS.
- No storage paths in API message metadata: PASS.
- Attachment filename search: PASS.
- Central fixture database counts restored: PASS.
- Legacy HRMS message table counts unchanged: PASS.
- Fixture filesystem cleanup: PASS.

The dedicated attachment suite completed with 34 PASS and 0 FAIL. It created a uniquely named group conversation for verified active Factor users 177 and 240, accepted the recipient membership, executed the scenarios, and removed only its recorded rows/files in referential reverse order.

## Browser/UI acceptance limitation

Automated rendered-browser acceptance was attempted, but no controllable browser was connected to this workspace. Therefore live click/upload, image rendering, dark/light visual comparison, and Network-panel verification are NOT RUN. PHP-rendered view lint and all three inline JavaScript blocks passed syntax compilation. The disposable database and metadata flows were exercised without relying on a browser.

## Server requirements

1. The configured `MESSAGING_STORAGE_ROOT` (or `<project-root>/files` fallback) must be writable by PHP.
2. PHP Fileinfo must be enabled. Image functions must be available.
3. Apache must permit the generated `.htaccess` deny rule (`AllowOverride` for the relevant directory). For Nginx, explicitly deny direct requests matching `/files/users/*/messaging/` and allow files only through the Messaging controller.
4. To allow eight maximum-size files in one request, configure at least `upload_max_filesize=15M` and preferably `post_max_size=128M`, plus suitable web-server request-body limits.
5. Deploy the new attachment service and all modified config/model/controller/view/route files together so the private-key metadata and authenticated rendering behavior remain synchronized.
6. No SQL deployment is required.
