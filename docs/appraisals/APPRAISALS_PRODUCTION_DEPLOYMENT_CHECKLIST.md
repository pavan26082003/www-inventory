# APPRAISALS_PRODUCTION_DEPLOYMENT_CHECKLIST

**Module:** HRMS Appraisals  
**Final E2E run:** APP-E2E-20260722-093359  
**Current verdict:** **READY WITH DOCUMENTED LIMITATIONS**

---

## Environment (verification template)

```
Environment verified:
LOCAL / DEVELOPMENT

Hostname: DESKTOP-RS4BIDG
Database: hrms_db
Base URL: http://localhost/
```

Repeat environment block on **staging/production** with actual hostname, DB, and URL before go-live.

---

## Pre-deploy code

- [ ] Deploy includes Phase 1 fixes (wizard perf, RF deep-links, rating fail-closed, My Appraisal gate)
- [ ] Deploy includes Phase 2 fixes (schema messaging, cycle lifecycle, M04/L01/L02)
- [ ] Deploy includes E2E fix: `AppraisalBaseModel::executeAffectedStatement` → `mysqliExecute`
- [ ] PHP version matches target (mysqli prepared statements verified on PHP 8+)
- [ ] `HRMS_Routes.php` dual admin/API routes intact
- [ ] Do **not** delete `HRMSAppraisalsModel` facade or unrouted monolith until callers proven zero (APR-M02)

---

## Database

- [ ] All 27 appraisal tables present (see [APPRAISALS_SCHEMA_INVENTORY.md](./APPRAISALS_SCHEMA_INVENTORY.md))
- [ ] Apply order: existing `database/hrms_appraisal_*.sql` patches only — no fake base schema
- [ ] **Do not** import local E2E run data (cycles 11–12, users 256–315) to production
- [ ] Brand settings: confirm `grade_mapping` source for final letter grades (brand default vs scale JSON)
- [ ] Rating scales / weight profiles locked on cycle publish

---

## E2E evidence (service layer — done locally)

- [ ] `results.json`: 19 pass / 0 fail / 0 skip
- [ ] Happy path result published and locked (reference: score 81, grade A on local run)
- [ ] Send-backs TEST 2–5 passed at service layer
- [ ] Bulk partial publish TEST 6 passed
- [ ] Security TEST 7 passed at service layer
- [ ] Reviewer perf: batch_in loader, preview_ms ≈ 13.2 for 50 users (local)

---

## Manual browser gate (required before READY FOR PRODUCTION)

- [ ] Complete [APPRAISALS_ROLE_E2E_MATRIX.md](./APPRAISALS_ROLE_E2E_MATRIX.md) browser column
- [ ] Complete [APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md](./APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md) render/save/reload
- [ ] Complete [APPRAISALS_DEEP_LINK_E2E_MATRIX.md](./APPRAISALS_DEEP_LINK_E2E_MATRIX.md) navigation
- [ ] NOPERRM user: HTTP 403 on `my_appraisal_data`
- [ ] Setup wizard Step 3 acceptable wall-clock on production-sized reviewer lists
- [ ] No console errors on five workspaces under real roles

**Status:** Browser automation **NOT RUN** on 2026-07-22 — block production sign-off until done.

---

## Security / permissions

- [ ] `MyAppraisalApiController::my_appraisal_data` permission gate present
- [ ] My Result forced own scope for HR viewers
- [ ] Team results reviewer-scoped
- [ ] RF actions gated by granular `appraisals.*` permissions
- [ ] Evidence URLs do not leak `writable/` or absolute filesystem paths

---

## Operations

- [ ] Rollback plan documented for Appraisals deploy
- [ ] Old demo data (cycles 2–4, template 8): owner decision per [APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md](./APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md)
- [ ] Monitoring for cycle wizard timeouts on large brands
- [ ] Reminder job still on facade (APR-M03) — document owner if cron depends on it

---

## Sign-off

| Role | Name | Date | Verdict |
|------|------|------|---------|
| Engineering | | | ☐ READY WITH LIMITATIONS ☐ READY FOR PRODUCTION ☐ NOT READY |
| QA | | | Browser matrix complete: ☐ Yes ☐ No |
| Product / HR owner | | | ☐ Approved |

**Reference report:** [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md)
