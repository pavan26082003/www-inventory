# HRMS Local Fix, Deployment, and Dead-File Cleanup Report

Date: 2026-09-08  
Workspace: `C:\Program Files\Ampps\www`  
Target stack: PHP 7.4.33, CodeIgniter 4, MySQL, Vanilla JavaScript, Lucide

## Outcome

The reported HRMS fixes are present in the active local application paths, 106 proven-dead HRMS files have been removed with a recoverable quarantine archive, and a clean deployment overlay has been produced.

Use `HRMS_CLEAN_RUNTIME_DEPLOY_20260908.zip` as an overlay at the CodeIgniter project root. It is not a replacement for the complete website. Its archive roots are exactly `API/`, `app/`, and `HRMS_Assets/`; it has no wrapper directory.

Production was not accessed or logged into. Consequently, the exact production Employee Directory exception and production storage/OPcache state remain unverified.

## Why the uploaded ZIP did not fix the server

Inspected archive: `C:\Users\ADMIN\Desktop\HRMS_latest.zip`  
SHA-256: `B9AE3848FEAEAA0BCA2A72258AD56CD333C412DC630569B94BBE30A1BC30B622`  
Files: 554

The important Employee, Attendance, configuration, view, model, and service files were generally present, but the archive topology was wrong:

- Every entry was wrapped in `HRMS_Inventory_V4/`.
- `Models/...`, `Views/...`, `Controllers/...`, `Services/...`, and `Config/...` needed to be below `app/...`.
- `Assets/HRMS_Assets/...` needed to be `HRMS_Assets/...` at project root.
- Even `API/...` was prevented from replacing the live API because it remained below the wrapper.

Therefore, extracting it at the site root created or refreshed a parallel tree instead of replacing the CodeIgniter files that the server actually executes. In deployment terms, the active server missed the update even where the logical file existed inside the ZIP.

The old archive also contained database exports and unrelated files. Those are deliberately absent from the replacement package.

## Confirmed fixes in the active local tree

### HRMS footer logo

The active shell is `app/Views/Hrms/index.php`, rendered by `HRMSBaseController::renderHrmsShell()`. It requested `Efactor-logo.png`, while the real Linux-case-sensitive file is `EFactor-logo.png`.

The active shell now requests the exact filename. The earlier `app/Views/Hrms/pages/index.php` was an inactive duplicate and has been removed.

### My Profile GPS/photo Self Check-In

The active Employee Details/My Profile partial now supplies the existing CodeIgniter CSRF name/hash to JSON and multipart writes, including Self Check-In. It also sends the supported CSRF headers and refreshes rotated tokens from responses. Successful response shapes were not changed.

This fixes the confirmed source-side condition capable of producing a pre-controller HTTP 403 when production CSRF protection is enabled. Production response bodies and filters were not accessed, so no stronger production claim is made.

### Employee Directory and Daily Attendance

The current local Employee Directory and Daily Attendance source already pass the controlled local regression recorded in the earlier run:

- Employee Directory page/data: HTTP 200, 19 rows.
- Daily Attendance: 26/26 rows; a no-match filter returned 0/0; clearing restored 26.
- Self-attendance model/storage transaction: passed and its fixture rows/files were cleaned.

No additional speculative controller or database change was made. The deployment defect was addressed by packaging the working active controller/model/view trees at their correct project-relative paths.

Daily Attendance's optional external sync HTTP 403 is treated as non-fatal by the active view so HRMS-owned rows still load. The external integration permission remains report-only.

## Dead-file cleanup

Exactly 106 files were removed:

| Category | Count | Evidence |
|---|---:|---|
| Unautoloaded duplicate API tree `V1/HRMS/` | 41 | `Api` is mapped to root `API`; active routes target `\Api\V1\HRMS\...` there. |
| Duplicate view tree `Views/Hrms/` outside CodeIgniter `APPPATH` | 54 | Active views resolve below `app/Views/Hrms/`. |
| Superseded or invalid view paths | 8 | Resolver mappings point to the nested active views; the active shell is `app/Views/Hrms/index.php`. |
| Unreferenced HRMS assets | 2 | References existed only in the removed inactive shell, or did not exist. |
| Unrouted replaced controller | 1 | The monolithic Appraisals API had no route or runtime reference; routed split controllers remain. |

Every removed file, size, reason, and original SHA-256 is recorded in `docs/hrms/HRMS_DEAD_FILE_QUARANTINE_MANIFEST_20260908.csv`.

Recoverable archive: `writable/backup/HRMS_DEAD_FILES_QUARANTINE_20260908.zip`  
Archive SHA-256: `68D5AA14201F25407DB5D135C5ABB4A85488E0E2133B66618B1C85BA2FB884C2`  
Archive size: 882,701 bytes  
Archived file entries: 106

The cleanup preserved all routed controllers, resolver-targeted views, active Employee/Attendance/Recruitment/Exit/Appraisals/Payroll files, all shared authentication files, and all non-HRMS `V1` and root `Views` content. A staged Employee Directory split controller was also preserved because an Employee test harness explicitly inspects it.

Two superseded deployment ZIPs were moved from the project root to `writable/backup/` so the clean runtime ZIP is the only `HRMS*.zip` deployment candidate at root. They remain recoverable and were not included in the new package.

## Clean replacement ZIP

Artifact: `HRMS_CLEAN_RUNTIME_DEPLOY_20260908.zip`  
SHA-256: `D6DC0E82DA31A19721816A4FCB7A0A4DC8DEB0084F41FF9115A31F7FE0A8DC3E`  
Archive size: 3,999,784 bytes  
Files: 277  
Full source-to-archive SHA-256 comparison: PASS

Included:

- `API/V1/HRMS/**`
- `app/Controllers/HRMS/**`
- `app/Models/HRMS/**`
- `app/Services/HRMS/**`
- `app/Views/Hrms/**`
- `HRMS_Assets/**`
- `app/Config/HRMS_Database.php`
- `app/Config/HRMS_Routes.php`
- `app/Config/HRMS_Storage.php`
- `app/Config/HrmsFinance.php`

Excluded:

- all SQL and database dumps;
- `.env`, logs, uploads, `writable/`, backups, tests, and reports;
- inactive `V1/HRMS/` and root `Views/Hrms/` trees;
- non-HRMS modules and external Tracking implementation;
- `app/Config/HRMSRecruitmentEmail.php`, because it currently contains environment-specific mail credentials and must not be propagated in a general deployment archive.

The complete package hash list is `docs/hrms/HRMS_CLEAN_RUNTIME_DEPLOY_MANIFEST_20260908.csv`.

## Verification results

| Check | Result |
|---|---|
| Required source and route audit | PASS, 0 failures |
| Active shell case-exact logo path | PASS |
| My Profile CSRF contract markers | PASS |
| Employee Details inline JavaScript | PASS |
| `HRMS_Assets/js/hrms.js` syntax | PASS |
| Recruitment/offer/onboarding inline JavaScript | PASS, 18 broader scripts plus 6 focused scripts |
| Routed HRMS controller files missing after cleanup | PASS, 0 missing |
| Resolver-targeted HRMS view files missing after cleanup | PASS, 0 missing |
| PHP lint: active HRMS API/controllers/models/services/views and packaged configs | PASS, 272 files, 0 failures |
| PHP 7.4 static token/API scan for the complete active HRMS runtime and HRMS configs | PASS, 273 files, 0 issues |
| Exact PHP 7.4.33 execution | NOT RUN; installed CLI is PHP 8.2.31 |
| Production login/live request verification | NOT RUN by instruction |
| Deployment ZIP structure and all entry hashes | PASS |

No destructive database cleanup was performed. No schema or data changes were made.

Database changes: none.

## Safe deployment

1. Back up the live destinations represented by `API/V1/HRMS`, `app/Controllers/HRMS`, `app/Models/HRMS`, `app/Services/HRMS`, `app/Views/Hrms`, `HRMS_Assets`, and the four included config files.
2. Preserve the live environment's `app/Config/HRMSRecruitmentEmail.php`; the clean ZIP intentionally does not contain it.
3. Extract `HRMS_CLEAN_RUNTIME_DEPLOY_20260908.zip` at the CodeIgniter project root and allow matching files to be overwritten. Do not extract it into an extra folder and do not replace the entire webroot.
4. Do not import any SQL from the older archive.
5. Invalidate OPcache/reload the applicable PHP service, then hard-refresh the browser.
6. Recheck the exact Employee Directory, Daily Attendance, and one authorized Self Check-In request. If one still fails, capture the response body and matching CodeIgniter/PHP log before making any database or permission change.

Absence from this ZIP does not delete old server files. If `HRMS_Inventory_V4/`, `V1/HRMS/`, or root `Views/Hrms/` exists on the server, archive it first and delete it only after independently confirming the live server uses the same CodeIgniter paths as this workspace.

## Remaining report-only risks

- The production Employee Directory 500 stack trace is still unavailable.
- Production filesystem ownership and OPcache state are unverified.
- External Attendance sync returns 403 and external Tracking returns 401 in the supplied screenshots; their owning integrations were not modified.
- The Recruitment email configuration stores a credential in source. It was excluded from the ZIP. Rotate that credential and migrate it to environment/secret storage in a separately approved security change.
