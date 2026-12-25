# HRMS Company Documents & Policies — Implementation Report

Date: 2026-11-23  
Brand tested: Artic Fox (`BR26W3Z5V8AD`)

## 1. Recruitment file-storage architecture (reused)

| Piece | Path / behavior |
|-------|-----------------|
| Root resolution | `Config\HRMS_Storage::root()` → optional `HRMS_STORAGE_ROOT`, else Linux `/var/www/html/files` if present, else `{DOCUMENT_ROOT\|FCPATH}/files` |
| Web files root | `HRMSStorageService::webFilesRoot()` prefers `{FCPATH}/files` when that directory exists (AMPPS local + portable server) |
| Recruitment pattern | `RecruitmentDocumentStorage` + keys under `hrms/recruitment/{brandId}/…` |
| Shielding | Stored files may end in `.php` with a 403 shield; folders get deny `.htaccess` |
| Streaming | Authenticated controllers resolve key → `readAuthorizedBytes` → private response headers |

Company documents follow the same root and shielding model. **No Windows absolute paths are hardcoded.**

## 2. Local / server storage path resolution

Conceptual layout:

`files/hrms/company-documents/{brand_id}/{document_id}/{version_id}/{uuid}/{stored}.pdf.php`

- Built by `HRMSStorageService::companyDocumentKey()`
- Written via `CompanyDocumentStorage` using `HRMSStorageService::webFiles()`
- Allowlisted in `FileStorageService::assertRelativeKey()`
- Direct URL denied in `files/.htaccess` (`hrms/company-documents`)

Local resolved root in AMPPS: `C:\Program Files\Ampps\www\files` (derived, not hardcoded in app code).

## 3. Settings → Documents & Policies

Fourth Settings tab (after Preferences), gated by `$canUpdateCompany`:

- Summary: Published / Draft / Pending Acknowledgments
- Register with search + category/status filters
- Actions: View, Edit Draft, Publish, Upload New Version, Version History, Acknowledgments, Archive
- Centered modals; no browser `alert`/`confirm`

View: `app/Views/Hrms/pages/settings/documents_policies.php`  
Shell: `app/Views/Hrms/pages/settings.php`

## 4–5. Upload, publish, immutable versions

Lifecycle:

1. Create draft + file → version `draft`
2. Publish → version `published`, document `published`, notifications for eligible employees
3. New version → new draft version (never overwrites prior PDF)
4. Publish v2 → prior published version becomes `superseded`
5. Archive → document `archived`

Publish is idempotent (`already_published` + `INSERT IGNORE` on publish events / notifications).  
Draft saves do **not** notify.

## 6. My Profile → Company Documents

- New tab **Company Documents** on own profile only
- Lists applicable published documents with status chips
- Preview / download via authenticated stream
- Acknowledge when required (explicit button; open ≠ acknowledge)
- Deep link: `my-profile` / `employee-details` with `tab=company-docs&document_id=`

### Employee relevance cleanup

**Attendance & Face** tab is no longer shown on the employee’s own My Profile. It remains available when an authorized admin opens another employee’s record.

## 7–8. Notifications

Table: `hrms_company_document_notifications`  
Triggers: first publish of a version (new or update).  
Bell UI: `HRMS_Assets/js/hrms.js` loads a **Company policies** section and deep-links to My Profile → Company Documents.  
Click marks the notification read.

## 9–10. Acknowledgments + admin register

- Unique `(version_id, user_id)` acknowledgment
- New published version can require a fresh acknowledgment
- Historical acks preserved
- Admin acknowledgments list + CSV export on the Settings document actions

## 11. Access enforcement

- Brand isolation on every query and stream
- Visibility: `all` | `branch` | `department`
- Admin write: `settings.manage` or `settings.company.edit`
- Admin read: also `settings.view` / `settings.company.view`
- Employees: login + brand + audience; cannot publish/archive; cannot acknowledge for others

## 12. Secure preview / download

- Private stream endpoints (admin + employee)
- `Cache-Control: private, no-store`
- No absolute filesystem paths in API JSON
- Direct `/files/hrms/company-documents/…` blocked by Apache rules

## 13. Database migration

Additive SQL (local applied):

`docs/sql/optional/HRMS_Company_Documents_Policies.sql`

Tables:

- `hrms_company_documents`
- `hrms_company_document_versions`
- `hrms_company_document_views`
- `hrms_company_document_acknowledgments`
- `hrms_company_document_notifications`
- `hrms_company_document_publish_events`

Provide this SQL separately for server deploy. Do not ship uploaded files or `.env`.

## 14. New / modified files

### New

- `docs/sql/optional/HRMS_Company_Documents_Policies.sql`
- `docs/reports/HRMS_Company_Documents_Policies_Implementation.md`
- `app/Services/HRMS/CompanyDocuments/CompanyDocumentStorage.php`
- `app/Services/HRMS/CompanyDocuments/CompanyDocumentService.php`
- `app/Models/HRMS/CompanyDocuments/CompanyDocumentModel.php`
- `API/V1/HRMS/HRMSCompanyDocumentsApiController.php`
- `app/Views/Hrms/pages/settings/documents_policies.php`
- `app/Views/Hrms/pages/employees/company_documents.php`

### Modified

- `app/Services/HRMS/HRMSStorageService.php` — `companyDocumentKey`, sensitive path deny
- `app/Services/Storage/FileStorageService.php` — allowlist + deny needles
- `app/Config/HRMS_Routes.php` — admin + employee + `api/v1/hrms` routes
- `files/.htaccess` — deny `hrms/company-documents`
- `app/Views/Hrms/pages/settings.php` — Documents & Policies tab
- `app/Views/Hrms/pages/employees/details.php` — Company Documents tab; hide Attendance & Face on own profile
- `HRMS_Assets/js/hrms.js` — policy notifications in bell

## 15. Actual test results (CLI E2E, 2026-11-23)

Executed against local `hrms_db` / Artic Fox:

| Scenario | Result |
|----------|--------|
| Create draft + store shielded PDF | Pass |
| Draft hidden from employees | Pass |
| Publish v1 + notifications (33 eligible) | Pass |
| Idempotent re-publish (single publish event) | Pass |
| Employee view + acknowledge once | Pass |
| Stream binary privately | Pass |
| Upload/publish v2; v1 superseded; v1 ack kept | Pass |
| v2 requires new acknowledgment | Pass |
| Storage key portable (no hardcoded Windows path in key) | Pass |
| Test records deleted after run | Pass |

Browser UI was not signed-in verified in this pass (session redirect). PHP lint clean on backend PHP files.

## 16. Remaining limitations

- Office DOC/DOCX preview is download/stream oriented (no in-browser conversion).
- Shell bell policy section depends on the employee notification endpoint succeeding for the logged-in user.
- Future-dated effective dates are shown on the register; published docs remain visible once published (status chip can show the future effective date).
- Identity & Access / My HR Summary tabs still follow existing permission gates (not removed).

## 17. Production deployment checklist

1. Deploy code files listed above (no `.env`, no DB config, no local uploads).
2. Apply `HRMS_Company_Documents_Policies.sql` on server `hrms_db` during a maintenance window.
3. Ensure `{storage_root}/files` is writable by the PHP user.
4. Confirm Apache/nginx still serves `/files` with the updated deny rules for `hrms/company-documents`.
5. Smoke: Settings → Documents & Policies → Add → Publish → employee My Profile → View → Acknowledge → bell notification.
6. Confirm Recruitment upload/preview still works unchanged.

## Acceptance workflow

**Settings → Documents & Policies → Upload → Publish → Notify Employees → My Profile → Review → Acknowledge → Admin Tracking**
