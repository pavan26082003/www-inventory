# Appraisals — Findings README

**Date:** 2026-07-22  
**Status:** Stabilization **Phase 1 + Phase 2 complete**. Final E2E CLI **PASS** (19/0/0). Browser matrix **NOT RUN**. Verdict: **READY WITH DOCUMENTED LIMITATIONS**.  
**Source of truth:** Currently installed code under `c:\Program Files\Ampps\www` (not older backups).

## What to read

| Document | Purpose |
|----------|---------|
| [APPRAISALS_E2E_AUDIT_REPORT.md](./APPRAISALS_E2E_AUDIT_REPORT.md) | Full E2E audit (sections A–M), prioritized issues |
| [STABILIZATION_PHASE1_REPORT.md](./STABILIZATION_PHASE1_REPORT.md) | Phase 1 fixes |
| [STABILIZATION_PHASE2_REPORT.md](./STABILIZATION_PHASE2_REPORT.md) | Phase 2 schema/lifecycle fixes |
| [APPRAISALS_SCHEMA_INVENTORY.md](./APPRAISALS_SCHEMA_INVENTORY.md) | Live DB table inventory + apply order |
| [APPRAISALS_CYCLE_STATUS_SEMANTICS.md](./APPRAISALS_CYCLE_STATUS_SEMANTICS.md) | Cycle lifecycle vs assignment progress |
| [APPRAISALS_STATE_TRANSITION_MAP.md](./APPRAISALS_STATE_TRANSITION_MAP.md) | Transition map |
| [APPRAISALS_FILE_DEPENDENCY_MAP_UPDATED.md](./APPRAISALS_FILE_DEPENDENCY_MAP_UPDATED.md) | File dependency map |
| [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md) | Final E2E run report (22 sections) — RUN_ID APP-E2E-20260722-093359 |
| [APPRAISALS_ROLE_E2E_MATRIX.md](./APPRAISALS_ROLE_E2E_MATRIX.md) | Role × scenario matrix |
| [APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md](./APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md) | Question-type matrix |
| [APPRAISALS_DEEP_LINK_E2E_MATRIX.md](./APPRAISALS_DEEP_LINK_E2E_MATRIX.md) | Deep-link / hash matrix |
| [APPRAISALS_DATA_CLEANUP_PLAN.md](./APPRAISALS_DATA_CLEANUP_PLAN.md) | KEEP vs manifest cleanup |
| [APPRAISALS_EXISTING_DATA_CLEANUP_INVENTORY.md](./APPRAISALS_EXISTING_DATA_CLEANUP_INVENTORY.md) | Data taxonomy A–F |
| [APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md](./APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md) | Owner approval for cycles 2–4, template 8 |
| [APPRAISALS_PRODUCTION_DEPLOYMENT_CHECKLIST.md](./APPRAISALS_PRODUCTION_DEPLOYMENT_CHECKLIST.md) | Pre-production checklist |
| This README | Short orientation for engineers |

## Architecture in one glance

```
UI (5 workspaces + inline JS)
  → HRMS_Routes.php (hrms/admin/appraisals/* + api/v1/hrms/appraisals/*)
    → API/V1/HRMS/Appraisals/*ApiController (6 split controllers)
      → Services/HRMS/Appraisals/* (writes / orchestration)
        → Models/HRMS/Appraisals/* (reads / domain persistence)
          → hrms_appraisal_* tables

Compatibility facade (deprecated): app/Models/HRMS/HRMSAppraisalsModel.php
Leftover monolith (unrouted): API/V1/HRMS/HRMSAppraisalsApiController.php
```

### Five workspaces

1. **Appraisal Dashboard** — overview + analytics  
2. **Appraisal Setup** — cycles / templates / rules & settings  
3. **My Appraisal** — current review / my result / history  
4. **Team Appraisals** — review queue / team results  
5. **Review & Finalize** — approval / calibration / publish / letters / actions  

### Backend split (confirmed present)

- Controllers: `API/V1/HRMS/Appraisals/` (6)  
- Models: `app/Models/HRMS/Appraisals/` (14)  
- Services: `app/Services/HRMS/Appraisals/` (9)  
- Action processor: `app/Services/HRMS/AppraisalActionRequestProcessor.php` (wired from `AppraisalActionService`)

## Verdict (short)

Domain split and Phase 1/2 stabilizations are in place. Highest-risk Phase 1/2 gaps are **addressed** (wizard freeze, RF deep-links, schema messaging, cycle lifecycle vs assignment progress, rating fail-closed, My Appraisal gate).

Still open: unrouted monolith controller (M02), reminder job on facade (M03), **full browser E2E matrix** (manual checklist in final report §20).

## Working rules for fixes

1. Dated backup before every Appraisals file edit.  
2. Do not restore older backups unless current code is proven broken.  
3. Do not re-monolith controllers/models.  
4. Keep `HRMSAppraisalsModel` as facade only (no new business logic).  
5. Preserve public URLs/API contracts unless a bug forces a change.  
6. No schema change without proven persistence gap.  
7. No fake UI for missing backend; do not remove working features for cosmetic cleanup.  
8. Fix CRITICAL → HIGH first; document reason / files / workflow / regression / tests per change.

## How to continue

1. Review [STABILIZATION_PHASE2_REPORT.md](./STABILIZATION_PHASE2_REPORT.md).  
2. After approval: optional M02/M03 cleanup, then full browser E2E TEST 1–10.  
3. Do not delete compatibility facade/controller until callers are proven zero.

## Manual validation still required

Browser/login role matrix and the 10 named E2E scenarios were **not** executed in the browser. Service-layer pass documented in [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md).
