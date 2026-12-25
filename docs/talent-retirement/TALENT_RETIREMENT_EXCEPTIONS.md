# Talent Retirement Cutover Exceptions

## Existing data exceptions (report only)

Read-only production precheck at 2026-07-28 11:59:21 found:

| Exception | Evidence | Action |
|---|---|---|
| Orphan Exit case | `hrms_exit_records.id=5`, brand 2, `user_id=71`, status `under_review`; employee 71 is absent | Do not rewrite. Business owner must identify the historical employee or archive the case through an approved data-repair change. |
| Completed checklist rows without a user assignee | IDs 12–17, brand 1, exit record 6; all completed | Preserved. No open unassigned tasks were found. Review if named-user audit attribution is required. |
| Accepted offers without employee handoff | 5 records | Preserved. Review readiness/identity and convert through the canonical Recruitment workflow only. |
| Onboarding rows without an accepted offer | 2 records | Preserved. Resolve historical lineage individually; do not fabricate an offer link. |
| Legacy Employee Sync grant | 1 `talent.employee_sync.*` role grant | Intentionally not auto-mapped by SQL. Employee Master permission owner must review. |
| Active legacy permissions | 24 rows are still active | Expected because product SQL is review-only and was not applied. Apply only after approval and precheck review. |

No offer cross-brand lineage issue and no duplicate onboarding-offer lineage were found.

## External-owner integration exceptions

### DMS legacy onboarding permission aliases

`app/Controllers/DMS/DMSBaseController.php` still refers to `talent.onboarding.*`. DMS is outside this cutover scope and was not modified. The reviewed SQL deactivates legacy permissions; therefore the DMS owner must adopt explicit Recruitment document/onboarding permissions before or with production permission cutover.

### Shared Requests direct writes

`app/Models/HRMS/HRMSRequestModel.php` retains historical request types/response keys (`talent_hiring`, `talent_exit`, `talent`) and directly coordinates Recruitment/Exit tables. Those values are a shared successful contract and were not removed. A later shared-integration change should route mutations through canonical Recruitment/Exit services while preserving response shapes.

### Shared authentication/browser acceptance

The available browser had no signed-in HRMS session. Protected page requests were intercepted by shared authentication and returned the sign-in page. Shared authentication was not altered and no credentials were created, extracted or reset.

## Runtime/tooling exceptions

- PHP 7.4.33 is unavailable; exact-target execution remains NOT RUN.
- The workspace has no `.git` directory. Git-aware deletion, checkpoint branch/tag and final commit are impossible in this copy. All removed files are recoverable from the filesystem checkpoint ZIP.
- No isolated SMTP sink was available.
- No disposable paired Factor + ERP identity environment was available for a real Employee Master conversion.

## Deliberately retained historical names

The following are not active Talent-module ownership:

- `hrms_talent_activity_timeline`: canonical lifecycle history writer/readers.
- `hrms_talent_email_logs`: Recruitment communication history.
- `hrms_talent_job_source_clicks` and `hrms_talent_job_source_links`: Recruitment sourcing history.
- `talent_priority`, `talent_pool_added_at`, `talent_pool_added_by`, lifecycle value `talent_pool`: historical candidate schema compatibility.
- Old Talent browser hashes/routes: compatibility redirects only.
- Old public form URLs: already-issued-link aliases that target the canonical Recruitment controller.
- Migration/test references: required to detect and retire legacy dependencies safely.

## Required follow-up before production SQL

1. Review the six existing-data groups above with HR/Recruitment/Exit owners.
2. Have the DMS owner replace legacy aliases.
3. Decide the one Employee Sync grant against Employee Master permissions.
4. Run `01-precheck.sql`, review every exception result, then approve `02-apply.sql`.
5. Run `03-verify.sql`; retain the audit ledger through the rollback window.
