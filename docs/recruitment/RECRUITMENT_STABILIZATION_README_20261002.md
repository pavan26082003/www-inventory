# Recruitment Stabilization Patch — 2026-10-02

## Apply order
1. Backup current files (or restore from your last known-good ZIP).
2. Extract this ZIP over the HRMS web root (preserve directory structure).
3. Apply SQL (idempotent) if deploying to a clean/new environment:
   - `app/Databases/hrms_recruitment_pre_offer_reconcile_20261002.sql`
   - Then `app/Databases/hrms_recruitment_onboarding_phase5_20261001.sql` if onboarding uploads table is missing.
4. Clear CI4 / OPcache if needed (restart PHP / Apache).
5. Configure scheduler token (see below).
6. Smoke-check Hiring Board → Open Job from capacity, Pre-Offer candidate upload, Onboarding modal.

## SQL order
1. `hrms_recruitment_pre_offer_reconcile_20261002.sql` (Phases 1–3 CREATE IF NOT EXISTS / ADD COLUMN)
2. Existing `hrms_recruitment_onboarding_phase5_20261001.sql` (if not already applied)

Do **not** drop `hrms_hiring_requests` or acknowledgement/history tables.

## Scheduler setup (no CLI)
Preferred: Windows Task Scheduler / cron calling HTTP:

```
POST /index.php/hrms/admin/recruitment/communications/process-due
Header: X-HRMS-Recruitment-Scheduler-Token: <secret>
Body/query: brand_id=<id>&limit=100
```

Environment variable (do not hardcode in code):

```
HRMS_RECRUITMENT_SCHEDULER_TOKEN=<long random secret>
```

Details: `docs/recruitment/RECRUITMENT_COMMUNICATIONS_SCHEDULER.md`

Opportunistic backup: each authenticated Recruitment API request ticks a small due batch via `tickDueRecruitmentCommunications()`.

CLI `php spark recruitment:communications` is **quarantined** (prints retirement message).

## Routes changed (behavior)
| Route | Change |
|-------|--------|
| POST `.../recruitment/jobs/create` | 410 retired (use create-from-capacity) |
| POST `.../recruitment/jobs/create-unplanned` (if routed) | 410 |
| POST `.../recruitment/workforce-plan/save\|status\|apply-increase` | 410 (Employee Master `headcount-plan/*` still writable) |
| Hiring Request mutate APIs | 410; GET historical kept |
| Public acknowledgement respond | 410 |
| Public offer `.../offer/{token}/document` | Implemented `downloadOffer` (token-scoped) |
| Recruitment V2 mutate / apply POST | 410 |
| POST `.../communications/process-due` | Session **or** scheduler token; limit 1–500 |

## Files changed
See ZIP contents + `docs/recruitment/RECRUITMENT_STABILIZATION_REPORT_20261002.md`.

## Historical items intentionally retained
- `hrms_hiring_requests` table + `HiringRequestWorkflowService` / model (read / audit)
- Job origin label “Historical Hiring Request”
- RecruitmentV2 GET reads / page shells
- Offer/acknowledgement historical records
- Quarantined CLI command file (not deleted)
- Setup template save endpoints already returning 410 (unchanged intent)
