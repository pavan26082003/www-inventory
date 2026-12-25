# Talent Management Retirement and Recruitment/Exit Cutover

## Outcome

Implementation completed on 2026-07-28. Talent Management no longer owns an active HRMS workflow. Recruitment owns the candidate lifecycle through pre-joining onboarding, Employee Master remains the only employee/employment owner, and Exit Management owns exit cases and offboarding coordination.

The active runtime no longer contains `HRMSTalentApiController`, `HRMSPublicTalentApiController`, `HRMSTalentModel`, `HRMSPublicTalentModel`, Talent page wrappers, Talent navigation, or a Talent write-permission dependency. Historical `hrms_talent_*` table names are retained where renaming would add migration risk; their active callers are canonical Recruitment or Exit components.

## Safety checkpoint

- Filesystem checkpoint: `writable/backup/talent-retirement-cutover-20260728-105522/`
- Checkpoint ZIP: `writable/backup/talent-retirement-cutover-20260728-105522.zip`
- Checkpoint ZIP SHA-256: `BFB33BECF1E99063BCB972C1418130B6254540427F2F78FF0AEF07D9EDCFE162`
- Captured files: 90 plus `PRE_CUTOVER_SHA256.csv` and nine late-captured originals.
- Git checkpoint/commit: not available. `git status --short` returns `fatal: not a git repository`; no `.git` metadata exists in this workspace. No commit hash was fabricated.

## Architecture map

| Concern | Before | After |
|---|---|---|
| Recruitment orchestration | Split between Recruitment and `HRMSTalentApiController`/`HRMSTalentModel` | Controllers, models, services, views, and routes under canonical Recruitment paths |
| Public applications | Talent-named public wrappers and mixed services | `RecruitmentPublicApiController` and Recruitment form/sourcing services; historical sent-link aliases delegate directly to it |
| Candidate pool | Talent Pool model/service/permission naming | Candidate Pool model/service/routes and `recruitment.candidate_pool.*`; historical database columns remain compatible |
| Pre-joining onboarding | Talent page/controller/model ownership | `RecruitmentOnboardingApiController`, `RecruitmentOnboardingModel`, Recruitment onboarding view and services |
| Employee conversion | Mixed Talent-era entry points | Recruitment calls the established Employee Master handoff; verified identity and idempotency gates remain enforced |
| Exit cases | Talent model/controller/page | Flat Exit-domain controller/model/resolver/view plus Employee Master exit handoff |
| Employee lifecycle mutation | Exit/Talent direct record mutation | `ExitEmployeeHandoffService` transaction updates Employee Master lifecycle, ends the primary assignment, releases the seat and audits the action |
| Authorization | Active `talent.*` aliases could participate | Explicit Recruitment and Exit intents; view-only never implies mutation; department-task grants cannot administer cases |
| Historical activity | Talent-named tables and owner | Retained physical names with canonical Recruitment/Exit owners and documented compatibility |

## Implemented changes and rationale

### Recruitment

- Extracted onboarding, application-form, sourcing and candidate-pool ownership into Recruitment models/services/controllers.
- Renamed `HRMSTalentEmail` to `HRMSRecruitmentEmail` and updated the canonical communication service.
- Replaced Talent Pool browser/API naming with Candidate Pool naming while accepting the old `talent_priority` input only as a historical data-contract fallback.
- Kept secure offer-response tokens, immutable offer documents, readiness checks, acknowledgements, handovers, document verification and conversion idempotency.
- Preserved the configured workforce-authority mode. Recruitment consumes the existing Employee Master workforce source; no competing headcount schema or authority was introduced.
- Updated active Recruitment views without replacing the approved page structure. Touched controls use the existing tokens, Outfit/Lucide conventions, solid fills and 5/6/8px radii.

### Exit

- Added canonical Exit controllers, `ExitManagementModel`, `ExitPermissionResolver`, Exit dashboard and Employee Master handoff service.
- Added duplicate-active-case, employee/brand, state-transition and completed-clearance guards.
- Restricted department-task users to assigned task cases and removed resignation reason, investigation/case details, personal contact fields and case-admin actions from that response/UI mode.
- Added optional department assignment propagation from checklist requirements. The reviewed SQL adds the supporting column/index/foreign key.
- Writes exit history to the retained lifecycle ledger through canonical Exit code.

### Routes and compatibility

| Historical browser route | Canonical destination | Strategy |
|---|---|---|
| `talent-overview` | `recruitment-dashboard` | 302 route redirect plus old-hash client redirect |
| `talent-hiring-requests` | `recruitment-hiring-jobs` | 302 redirect, requests tab |
| `talent-job-openings` | `recruitment-hiring-jobs` | 302 redirect, jobs tab |
| `talent-candidates` | `recruitment-candidate-pipeline` | 302 redirect |
| `talent-interviews` | `recruitment-selection-offers` | 302 redirect, interviews tab |
| `talent-offers` | `recruitment-selection-offers` | 302 redirect, offers tab |
| `talent-onboarding` | `recruitment-onboarding` | 302 redirect |
| `talent-employee-sync` | `employee-list` | 302 redirect |
| `talent-public-forms` | `recruitment-setup` | 302 redirect, forms tab |
| `talent-exit-management` | `exit-dashboard` | 302 redirect |

Legacy Talent admin mutation routes were removed. Two historical public form URLs remain because already-issued links may exist: `GET /hrms/public/talent/form/{token}` and `POST /hrms/public/talent/form/{token}/submit`. They contain no Talent logic and target `RecruitmentPublicApiController` directly.

### Permission migration

Active code recognizes explicit Recruitment permissions for jobs, candidates/applications, candidate pool, interviews, offers/approval, templates, communications, onboarding, document/identity verification, waivers and Employee conversion. Exit uses explicit case, clearance, task, settlement, completion, settings and department-task permissions.

The review-only SQL performs a narrow grant migration with an audit ledger:

- `talent.view` maps only to Recruitment/Exit read permissions, never a write permission.
- Legacy write grants map only to the corresponding explicit canonical capability.
- `talent.employee_sync.*` is not auto-mapped; it requires an Employee Master authorization review.
- Existing user overrides are migrated without broadening denied/allow semantics.
- Old permission rows are deactivated only by `02-apply.sql` and are recoverable through the audit-led rollback.

## Database deliverables

- `database/talent_retirement_cutover/01-precheck.sql`
- `database/talent_retirement_cutover/02-apply.sql`
- `database/talent_retirement_cutover/03-verify.sql`
- `database/talent_retirement_cutover/04-rollback.sql`

These scripts are review-only and were **not applied to the production database**. They use qualified table names, guarded/idempotent DDL and data changes, an audit ledger, verification queries and targeted rollback. The complete sequence—including a second apply, rollback, reapply and final rollback—passed on disposable database clones.

## Preserved deliberate `talent` references

- `hrms_talent_activity_timeline`, `hrms_talent_email_logs`, `hrms_talent_job_source_clicks`, and `hrms_talent_job_source_links`: historical physical table names; canonical Recruitment/Exit callers own current behavior.
- Candidate lifecycle/database columns such as `talent_priority` and `talent_pool_added_*`: retained data compatibility; visible/module terminology is Candidate Pool.
- Browser redirects, old-hash mapping, migration SQL and regression tests: compatibility or verification only.
- `HRMSRequestModel` and dashboard response key `talent`: retained successful response/data contract for shared consumers; visible labels were changed to lifecycle wording.
- Employee Master strings `@talentdemo.test`, `talentdemo` and `tm-demo`: historical disposable-fixture detection/cleanup markers only.
- `DMSBaseController` legacy permission strings: external DMS-owned exception, not an active Recruitment/Exit authorization source. See the exceptions report.

The Finance search hit `totalEntries`, which merely contains the character sequence “talent” across the word boundary and is not a Talent dependency.

## Scope confirmation

No Payroll, Attendance, Finance, Assets, Appraisals, Leave, Field Operations, shared authentication, or DMS source was modified. Employee Master files were touched only for the required Recruitment intake fallback, Exit navigation, governed handoff compatibility and validation expectations. Shared Requests/Dashboard files received narrow terminology/route compatibility changes; their remaining direct-write integration is reported, not expanded.

Exact modifications and reasons are in `TALENT_RETIREMENT_CHANGED_FILES.md`; obsolete removals are in `DELETE_MANIFEST.md`; results and runtime limits are in `TALENT_RETIREMENT_TEST_REPORT.md`; data and external-owner exceptions are in `TALENT_RETIREMENT_EXCEPTIONS.md`.
