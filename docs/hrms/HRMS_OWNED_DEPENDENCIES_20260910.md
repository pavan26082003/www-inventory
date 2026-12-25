# HRMS-owned service and Attendance dependency changes

Date: 2026-09-10  
Workspace: C:/Program Files/Ampps/www  
Status: implemented locally; offline verification passed. Not deployed or verified on efactor.tech.

## Requested scope and findings

HRMS imported two services outside its own service tree. Five recruitment consumers used the Common rich-text sanitizer; AppraisalDownstreamApplyService used the ERP universal request service to mirror completion/rejection.

The AttendanceDevice database dependency had **not** been completely removed. HRMSAttendanceModel still imported its config, opened its connection, selected device/event rows and updated external event processing status. The legacy device-db-sync and face-sync model paths could reach this implementation; the demo controller route also delegated to the legacy sync route. The normal external-sync path already used AttendanceApiClient.

## Implemented changes

- Added HRMS-owned implementations at `app/Services/HRMS/Support/RichTextSanitizer.php` and `app/Services/HRMS/Integrations/ErpUniversalRequestService.php`. Their complete class bodies match the pre-change implementations; only namespaces and ownership documentation differ. They do not extend/include the original shared services.
- Changed all six HRMS consumer imports to the new namespaces. Letter sanitization, merge-field validation, communication behavior and ERP request status contracts remain unchanged.
- Removed the AttendanceDevice config import, connection property, direct database reader/writer, direct event/device queries, direct-only group importer and external database acknowledgement updater from HRMSAttendanceModel.
- Kept `syncDeviceDatabaseAttendance()` as an HTTP-only adapter. Kept `syncFaceRecognitionAttendance()` and legacy controller/route names. The legacy summary still includes `branch_id`; HTTP result details are additive.
- Retained the existing HTTP import/calculation engine, HRMS-owned mappings, source codes, punch/import idempotency and HTTP acknowledgements. Missing API configuration or an API outage does not trigger a database fallback.
- Corrected controller comments/messages that described the retired direct DB transport. Existing authentication, permission checks and successful JSON envelopes were not changed.
- Updated two existing harness assertions which explicitly required the old DB fallback. Added a safe offline regression harness.

The historical string `attendance_device_db` remains in source/import identities and some metadata. It is **not a connection**: changing these keys could duplicate previously imported punches.

## Exact runtime files to upload together

These are a **patch to the current deployment**, not a complete HRMS replacement package:

1. `app/Services/HRMS/Support/RichTextSanitizer.php` — NEW; create the directory with exact capitalization.
2. `app/Services/HRMS/Integrations/ErpUniversalRequestService.php` — NEW; create the directory with exact capitalization.
3. `app/Models/HRMS/Recruitment/RecruitmentSetupModel.php` — MODIFIED; replace the corresponding file.
4. `app/Services/HRMS/Recruitment/RecruitmentCommunicationService.php` — MODIFIED; replace the corresponding file.
5. `app/Services/HRMS/Recruitment/RecruitmentCommunicationOutboxService.php` — MODIFIED; replace the corresponding file.
6. `app/Services/HRMS/Recruitment/OnboardingAcknowledgementTemplateRenderer.php` — MODIFIED; replace the corresponding file.
7. `app/Services/HRMS/Recruitment/OfferTemplateRenderer.php` — MODIFIED; replace the corresponding file.
8. `app/Services/HRMS/Appraisals/AppraisalDownstreamApplyService.php` — MODIFIED; replace the corresponding file.
9. `app/Models/HRMS/HRMSAttendanceModel.php` — MODIFIED; replace the corresponding file.
10. `API/V1/HRMS/HRMSAttendanceApiController.php` — MODIFIED; replace the corresponding file.

No route, framework autoloader, database config, schema, asset or view changes are required for this patch. CI's existing App namespace mapping resolves the new service directories.

Additional changed/new non-runtime files:

- `tests/hrms/attapi_e2e_runner.php` — modified; no longer expects a direct DB fallback.
- `tests/hrms/pageload_refresh_e2e_runner.php` — modified; requires removal of the direct DB dependency.
- `tests/hrms/hrms_owned_dependencies_test.php` — new; isolated regression test with strict database/network doubles and frozen pre-relocation class-body hashes.
- `docs/hrms/HRMS_OWNED_DEPENDENCIES_20260910.md` — new; this report, deployment notes and test evidence.
- `docs/hrms/HRMS_OWNED_DEPENDENCIES_20260910.manifest.json` — new; before/after SHA-256, baseline coverage and artifact inventory. Its own hash is excluded to avoid self-reference.

## Files intentionally not deleted or modified

- `app/Services/ERP/ErpUniversalRequestService.php`: still used by `API/V1/ERP/ErpRequestsApiController.php` and the root V1 ERP copy. Removing it from the shared site would break ERP.
- `app/Services/Common/RichTextSanitizer.php`: preserved outside HRMS; no remaining HRMS runtime imports.
- `app/Config/AttendanceDevice_Database.php`: left in the shared repository, but HRMS no longer loads or calls it.
- `app/Config/HRMS_Routes.php`: unchanged; legacy URLs remain valid.

Those three retired HRMS dependencies can be omitted from an **HRMS-only** update. Do not delete shared ERP files from a server hosting ERP. This was dependency removal, not a whole-site dead-file cleanup.

## Remaining required configuration and deployment safety

- HRMS still requires its existing `HRMS_Database` configuration.
- The HRMS-owned ERP bridge still uses `Config/ERP_Database.php` and existing `erp_requests` data. Other HRMS integrations also use ERP/Factor dependencies. This change does not make the entire HRMS standalone, move ERP-owned data, or redesign appraisal handoff.
- Production hardware attendance requires a reachable `ATTENDANCE_API_BASE_URL`, the appropriate `ATTENDANCE_API_TOKEN` when the API requires one, and existing brand/company mappings. Do not copy localhost/mock URLs or local credentials into production.
- Preserve the production .env, configured keys, runtime storage and uploaded evidence. This patch includes no credentials.
- Back up the exact existing runtime files, then upload the complete list above in one release. If PHP OPcache does not validate changed files automatically, have the host reload it after deployment.
- Verify attendance API health and an authorized sync on the server; verify an offer/onboarding letter and an appraisal request status mirror. Those are deployment acceptance checks, not checks performed by this run.
- To roll back, restore all eight modified runtime files from the pre-deployment backup together. Remove the two newly introduced HRMS service files only after restoring their consumer imports.

## Validation

| Check | Result |
| --- | --- |
| Offline dependency suite on installed PHP 8.2.31 | PASS: 41/41 |
| Same suite with `php -n` (no php.ini) | PASS: 41/41 |
| PHP lint for all 13 changed/new PHP files | PASS |
| Existing static PHP 7.4 scan of active HRMS tree | PASS: 275 files, 0 reported compatibility issues |
| Active HRMS models/services/controllers/views/API search for retired classes and direct ad_devices/ad_attendance_events SQL | PASS: no matches |
| Scoped before/after SHA-256 comparison | Only the listed 13 PHP files changed/appeared; no unexpected changes among 264 baseline files |
| Shared originals and HRMS routes hash comparison | Unchanged |
| Exact PHP 7.4.33 execution | NOT RUN: installed CLI used for this work is 8.2.31 |
| Real MySQL/HTTP integration and authenticated browser workflow testing | NOT RUN: isolated tests only; no live server login or requests |
| Existing database-writing Attendance E2E runners | NOT RUN; only their retired-fallback assertions were updated |

The static compatibility scan is not a substitute for running PHP 7.4.33. The no-INI test checks the sanitizer fallback and isolated behavior, not a real database connection without mysqlnd. The ERP service retains its existing mysqli get_result requirement; no database-driver redesign was included.

All test objects/data were in memory. No real database connections, fixture rows, uploads, network requests, schema updates or destructive cleanup occurred. **Database changes: none.**

This fixes the requested dependency boundaries; it does not establish the cause of the separate production Employee Directory HTTP 500 or claim to repair that server failure.

## Reproduction commands and evidence

```powershell
php tests/hrms/hrms_owned_dependencies_test.php
php -n tests/hrms/hrms_owned_dependencies_test.php
php tests/hrms/check_hrms_php74_compat.php
```

Normal-run captured output (the no-INI run passed the same checks):

```text
PASS syncDeviceDatabaseAttendance uses HTTP
PASS syncDeviceDatabaseAttendance retains import identity
PASS syncDeviceDatabaseAttendance forwards mapped brand and filters
PASS syncDeviceDatabaseAttendance preserves legacy branch summary
PASS syncDeviceDatabaseAttendance unconfigured fails without fallback
PASS syncDeviceDatabaseAttendance outage fails without fallback
PASS syncDeviceDatabaseAttendance invalid brand rejected before HTTP
PASS syncFaceRecognitionAttendance uses HTTP
PASS syncFaceRecognitionAttendance retains import identity
PASS syncFaceRecognitionAttendance forwards mapped brand and filters
PASS syncFaceRecognitionAttendance preserves legacy branch summary
PASS syncFaceRecognitionAttendance unconfigured fails without fallback
PASS syncFaceRecognitionAttendance outage fails without fallback
PASS syncFaceRecognitionAttendance invalid brand rejected before HTTP
PASS syncAttendanceApiEvents uses HTTP
PASS syncAttendanceApiEvents retains import identity
PASS syncAttendanceApiEvents forwards mapped brand and filters
PASS syncAttendanceApiEvents unconfigured fails without fallback
PASS syncAttendanceApiEvents outage fails without fallback
PASS syncAttendanceApiEvents invalid brand rejected before HTTP
PASS Cross-brand event rejected and acknowledged through HTTP
PASS Unmatched employee audited in HRMS and acknowledged through HTTP
PASS Acknowledgement outage is reported without DB fallback
PASS Sanitizer blocks active content and preserves supported merge fields
PASS Sanitizer rejects empty content
PASS Sanitizer rejects unknown merge fields
PASS Subject normalization preserved
PASS Offer renderer uses HRMS sanitizer and escapes candidate data
PASS Onboarding handover renderer uses HRMS sanitizer
PASS RichTextSanitizer complete class-body parity
PASS ErpUniversalRequestService complete class-body parity
PASS HRMS ERP bridge completes the existing request
PASS HRMS ERP bridge rejects by existing idempotency key
PASS Unknown ERP request is not created or updated
PASS app/Models/HRMS has no retired dependency references
PASS app/Services/HRMS has no retired dependency references
PASS app/Controllers/HRMS has no retired dependency references
PASS API/V1/HRMS has no retired dependency references
PASS app/Views/Hrms has no retired dependency references
PASS Existing sync routes retained
PASS No shared service or Config database class was loaded
RESULT checks=41 failures=0 real_db_writes=0 network_requests=0
PHP_FILES_SCANNED=275
PHP74_COMPAT_ISSUES=0
```
