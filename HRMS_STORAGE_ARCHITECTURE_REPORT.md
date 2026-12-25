# HRMS File Storage Architecture Report

Generated from source audit and refactor implementation.

## 1. Storage audit (pre-refactor findings)

| Feature | Current code/file | Current filesystem path | Current DB value | Public URL if any | File type/purpose | Employee/user owned? | Confidential? | Recommended new path | Migration required? |
|---|---|---|---|---|---|---|---|---|---|
| Employee personal documents | `HRMSEmployeeModel` | `{DOCROOT}/files/users/{factorUserId}/hrms/personal_docs/...` | `files/users/{id}/hrms/personal_docs/...` | Yes (`base_url` + path) | ID/certs/employment docs | Yes (factor user) | Yes | `users/{id}/hrms/employee-master/employment-documents/...` (DB URL key still `files/users/...`) | Copy + optional DB rename |
| Appraisal evidence | `AppraisalEvidenceModel` | `{FCPATH}/files/users/{factorUserId}/hrms/appraisals/evidence/...` | `files/users/.../evidence/...` | Often yes | Review evidence | Yes | Medium | Same tree under storage root | Soft (already near-canonical) |
| Appraisal letters | `AppraisalLetterService` | `{WRITEPATH}/hrms/appraisals/{brand}/{folder}/letters/...` | `hrms/appraisals/...` | No (auth stream) | Generated PDF letters | Prefer factor user | Yes | `users/{factorUserId}/hrms/appraisals/letters/...` (or `brands/...` if no factor id) | Yes (copy from writable) |
| Attendance live photo | `HRMSSelfAttendanceApiController` | `{DOCROOT}/files/users/{factorUserId}/hrms/attendance/evidence/...` (+ legacy WRITEPATH uploads) | `files/users/...` or `attendance_evidence/...` | No (auth stream + htaccess) | GPS punch proof | Yes (factor required) | Yes | `users/{id}/hrms/attendance/evidence/{Y}/{m}/...` | Soft / legacy copy |
| Settings profile photo | `HRMSSettingsApiController` | `files/users/{folderId}/hrms/settings/profile-photo/...` | `files/users/...` | Yes | Avatar | Prefer factor user | Low | `users/{factorUserId}/hrms/settings/profile-photo/...` | Soft |
| Company logo | `HRMSSettingsApiController` | `files/users/brand-{brandId}/hrms/settings/company-logo/...` | `files/users/brand-...` | Yes | Brand asset | No (company) | Low | `brands/{brandId}/hrms/company-logo/...` | Yes |
| Recruitment public form docs | `RecruitmentDocumentStorage` | `files/hrms/recruitment/{brand}/forms/...` | `files/hrms/recruitment/...` | Yes | Resume/candidate uploads | No (pre-hire) | Medium | `candidates/{brandId}/hrms/recruitment/forms/...` | Yes |
| Offer PDFs | `OfferDocumentService` | `{WRITEPATH}/hrms/recruitment/offers/{brand}/{offer}/...` | `hrms/recruitment/offers/...` | No (auth) | Offer letter PDF | No until hire | Yes | `candidates/{brandId}/hrms/recruitment/offer-letters/{offerId}/...` | Yes |
| Onboarding docs / signed acks | `RecruitmentDocumentStorage` | `{WRITEPATH}/recruitment/onboarding-*` | `recruitment/onboarding-...` | No (auth) | Onboarding packets | Candidate until hire | Yes | `candidates/{brand}/hrms/recruitment/onboarding/...` | Yes |
| ER case evidence | `HrCaseEvidenceStorageService` | `{WRITEPATH}/hr_cases/evidence/{brand}/{case}/...` | `hr_cases/evidence/...` | No (auth) | Disciplinary evidence | Case-scoped | **Critical** | `brands/{brandId}/hrms/employee-relations/cases/{caseId}/...` | Yes |
| HRMS message attachments | `HRMSMessagesApiController` | `{FCPATH}/files/timeline_files/hrms_messages/{brand}/{thread}/...` | `files/timeline_files/...` | Download via auth API | Chat files | Brand/thread | Medium | `brands/{brandId}/hrms/messages/{threadId}/...` | Yes |
| Exit management | Exit services | Metadata / DMS references only | N/A local binary | N/A | Exit packets | Would be employee | Yes | `users/{id}/hrms/exit/...` when local uploads appear | No (none found) |
| Leave attachments | — | None found | — | — | — | — | — | — | No |
| Payroll payslips | Payroll APIs | `pdf_path` null / no local writer found | — | — | — | — | — | — | No |

**Two historical roots:** public `{DOCUMENT_ROOT|FCPATH}/files/...` and private `{WRITEPATH}/...`.

---

## 2. Final canonical architecture

```text
{HRMS_STORAGE_ROOT}/                          # Production: /var/www/html/files
├── users/{factor_user_id}/hrms/
│   ├── employee-master/
│   │   └── employment-documents/{documentUuid}/...
│   ├── appraisals/
│   │   ├── evidence/{assignmentId}/{questionId}/...
│   │   └── letters/{cycleFolder}/...
│   ├── attendance/
│   │   └── evidence/{YYYY}/{MM}/...
│   ├── settings/
│   │   └── profile-photo/...
│   ├── recruitment/          # reserved for post-hire handoff
│   ├── employee-relations/   # reserved for employee-bound ER docs
│   ├── exit/                 # reserved when local exit uploads exist
│   └── other/
├── brands/{brand_id}/hrms/
│   ├── company-logo/
│   ├── messages/{threadId}/
│   ├── appraisals/letters/{fallbackFolder}/...   # only when no factor user
│   └── employee-relations/cases/{caseId}/...
├── candidates/{brand_id}/hrms/recruitment/
│   ├── forms/{formId}/{uuid}/...
│   ├── offer-letters/{offerId}/...
│   └── onboarding/
│       ├── documents/...
│       └── acknowledgements/...
└── private/... / legacy/...                  # migration holding areas for old WRITEPATH trees
```

**DB convention (chosen):** portable web-relative keys for historically public assets:

```text
files/users/{factor_user_id}/hrms/...
files/brands/{brand_id}/hrms/...
files/candidates/{brand_id}/hrms/...
```

Physical resolve:

```text
absolute = HRMS_STORAGE_ROOT + '/' + strip_leading_files(storage_key)
```

Confidential keys (offers, onboarding, ER, appraisal letters) store **without** requiring a public URL; they remain stream-only. Sensitive dirs get Apache deny `.htaccess` on create.

**Config:** `app/Config/HRMS_Storage.php`  
**Service:** `app/Services/HRMS/HRMSStorageService.php`  
**Env override:** `HRMS_STORAGE_ROOT` (Windows/dev → local `{project}/files`)

---

## 3. Changed files

### New
- `app/Config/HRMS_Storage.php`
- `app/Services/HRMS/HRMSStorageService.php`
- `tests/hrms/migrate_hrms_storage.php`
- `HRMS_STORAGE_ARCHITECTURE_REPORT.md` (this file)

### Refactored callers
- `app/Models/HRMS/HRMSEmployeeModel.php`
- `app/Models/HRMS/Appraisals/AppraisalEvidenceModel.php`
- `app/Services/HRMS/Appraisals/AppraisalLetterService.php`
- `app/Services/HRMS/Recruitment/OfferDocumentService.php`
- `app/Services/HRMS/Recruitment/RecruitmentDocumentStorage.php`
- `app/Services/HRMS/HrCases/HrCaseEvidenceStorageService.php`
- `app/Controllers/HRMS/HRMSBaseController.php`
- `API/V1/HRMS/HRMSSelfAttendanceApiController.php`
- `API/V1/HRMS/HRMSSettingsApiController.php`
- `API/V1/HRMS/HRMSMessagesApiController.php`
- `V1/HRMS/HRMSSelfAttendanceApiController.php` (mirror sync)
- `V1/HRMS/HRMSSettingsApiController.php` (mirror sync)

---

## 4. Database changes

- **No schema migrations** added.
- New writes change path **string values** only:
  - Personal docs: `.../personal_docs/...` → `.../employee-master/employment-documents/...` (still under `files/users/{factorId}/hrms/`)
  - Company logo: `files/users/brand-{id}/...` → `files/brands/{id}/hrms/company-logo/...`
  - Offers/onboarding/ER/appraisal letters: new relative keys under `candidates/` / `brands/` / `users/`
- Existing rows keep old path strings; resolvers accept legacy WRITEPATH + old public paths.

---

## 5. Existing-file migration

Script: `php tests/hrms/migrate_hrms_storage.php --dry-run` then `--apply`.

Behavior:
- **Copy only** (never delete sources)
- Skip identical destinations (idempotent)
- Log conflicts / missing files to `writable/logs/hrms_storage_migration_*.log`
- `--update-db` is intentionally a guarded warning (no blind bulk UPDATE)

Recommended order on Linux:
1. Set ownership on `/var/www/html/files` (section 7)
2. Dry-run migration
3. Apply copy
4. Spot-check downloads for sample employees / cases / offers
5. Only then optional DB path rewrites for renamed categories
6. Keep old trees until confirmed

Rollback: delete only newly copied destinations; originals remain untouched.

---

## 6. Remaining exceptions

| Location | Why outside `users/{factor_user_id}/hrms/` |
|---|---|
| `brands/{brandId}/hrms/company-logo/` | Company asset, not employee-owned |
| `brands/{brandId}/hrms/messages/` | Thread/brand conversation scope |
| `brands/{brandId}/hrms/employee-relations/cases/{caseId}/` | Case-scoped multi-party confidential evidence |
| `candidates/{brandId}/hrms/recruitment/...` | Pre-hire; no factor user yet |
| `brands/.../appraisals/letters/...` | Fallback when appraisal letter has no factor user id |
| Exit / leave / payroll binaries | No local HRMS writers found (DMS/metadata only) |
| Legacy `private/` + `legacy/` buckets | Temporary homes for migrated WRITEPATH trees until DB cutover |

---

## 7. Linux server setup (document only — do not auto-run destructive ops)

```bash
sudo mkdir -p /var/www/html/files/users /var/www/html/files/brands /var/www/html/files/candidates
sudo chown -R www-data:www-data /var/www/html/files
sudo chmod -R 775 /var/www/html/files
```

Optional Apache/nginx: ensure confidential trees are not world-readable even if `files/` is under the docroot (app also writes deny `.htaccess` into sensitive dirs). Prefer auth streaming for ER / offers / attendance / letters.

Windows / Ampps development:

```text
HRMS_STORAGE_ROOT=C:\Program Files\Ampps\www\files
```

(or leave unset — config falls back to `{DOCUMENT_ROOT|FCPATH}/files` on non-Linux)

---

## 8. Verification examples

With production root `/var/www/html/files` and factor user `117`:

```text
Storage key:  users/117/hrms/appraisals/letters/cycle-42/letter.pdf
Absolute:     /var/www/html/files/users/117/hrms/appraisals/letters/cycle-42/letter.pdf
DB/URL key:   files/users/117/hrms/appraisals/letters/cycle-42/letter.pdf   (for public-style assets)

Storage key:  users/117/hrms/employee-master/employment-documents/{uuid}/file.pdf
Absolute:     /var/www/html/files/users/117/hrms/employee-master/employment-documents/{uuid}/file.pdf

Storage key:  candidates/3/hrms/recruitment/offer-letters/99/offer-v1-....pdf
Absolute:     /var/www/html/files/candidates/3/hrms/recruitment/offer-letters/99/offer-v1-....pdf

Storage key:  brands/3/hrms/employee-relations/cases/55/{uuid}/evidence_....pdf
Absolute:     /var/www/html/files/brands/3/hrms/employee-relations/cases/55/{uuid}/evidence_....pdf
```

Local Ampps verification (this environment, actually run):

```text
ROOT=C:\Program Files\Ampps\www\files
KEY=users/117/hrms/appraisals/letters/42/letter.pdf
ABS=C:\Program Files\Ampps\www\files\users\117\hrms\appraisals\letters\42\letter.pdf
URL=files/users/117/hrms/appraisals/letters/42/letter.pdf
ensureDirectory: OK
```

On Linux production (with unset `HRMS_STORAGE_ROOT` and `/var/www/html/files` present or Linux host), the same key resolves to:

```text
/var/www/html/files/users/117/hrms/appraisals/letters/42/letter.pdf
```

---

## 9. Regression status

| Workflow | Status | Notes |
|---|---|---|
| 1. Upload (employee docs) | NOT RUN | Code path refactored; needs live HRMS session |
| 2. Generated documents (offers/letters) | NOT RUN | |
| 3. Download / stream | NOT RUN | Resolvers keep legacy + new roots |
| 4. Preview/view | NOT RUN | |
| 5. Replace/update | NOT RUN | |
| 6. Delete where supported | NOT RUN | |
| 7. Old-record access | NOT RUN | `resolveExistingFile` covers WRITEPATH + files/ |
| 8. New-record access | NOT RUN | |
| 9. Missing-file handling | NOT RUN | |
| 10. Duplicate filename handling | NOT RUN | Timestamp+random names retained |
| 11. Directory auto-creation | PASS (probe) | `ensureDirectory` created `users/117/hrms/other/_probe` on Ampps |
| 12. Permission-denied handling | NOT RUN | Throws / returns explicit messages |
| 13. Invalid extension | NOT RUN | Existing validators retained |
| 14. Oversized file | NOT RUN | |
| 15. Unauthorized access | NOT RUN | Auth gates unchanged |
| 16. Employee scope | NOT RUN | |
| 17. Brand scope | NOT RUN | |
| 18. ER confidential evidence | NOT RUN | Still API-streamed; htaccess deny |
| 19. Exit documents | NOT RUN | No local upload path found |
| 20. Recruitment/offer/onboarding | NOT RUN | |
| 21. Appraisal letters | NOT RUN | |
| 22. Employee Master documents | NOT RUN | |
| PHP 7.4.33 binary compatibility | NOT RUN | Syntax linted on host PHP; no PHP 8-only syntax introduced in new storage files |

**Syntax lint:** PASS for new/refactored PHP files listed in section 3.

Do not treat end-to-end workflows as PASS until exercised against a real brand with known factor user ids on Linux production storage.

