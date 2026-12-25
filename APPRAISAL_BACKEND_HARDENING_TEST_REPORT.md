# Appraisals Backend Hardening — Test Report

**Date:** 2026-07-16  
**Environment:** AMPPS Windows · PHP CLI 8.2.31 (runtime target remains PHP 7.4 compatible) · MySQL 8.0.46 (`hrms_db`)

## Summary

Hardening Checkpoints 1–5 were implemented in code. Automated verification below distinguishes what was actually executed.

## Results

| Area | Status | Notes |
|------|--------|-------|
| PHP lint — changed PHP files | **Passed** | Model, trait, processor, ERP API/client/service, roles, routes, appraisals API |
| Additive migration on MySQL 8.0.46 | **Passed** | `database/hrms_appraisal_backend_hardening.sql` applied to `hrms_db`; cycle `status` widened to `VARCHAR(40)`; revision/action columns present |
| Migration syntax MySQL 5.7 compatibility review | **Partially tested** | Script uses INFORMATION_SCHEMA + prepared SQL only (no `ADD COLUMN IF NOT EXISTS`). Not executed on a live MySQL 5.7 instance |
| MySQL 5.7 live apply | **NOT RUN — environment unavailable** | Only MySQL 8.0.46 is installed in this AMPPS environment |
| ERP Requests API create/status (HTTP) | **NOT RUN — environment unavailable** | Endpoints added; full HTTP round-trip through web server not executed in this session |
| Action processor no direct `erp_db` write | **Passed** (static) | `AppraisalActionRequestProcessor` uses `ErpRequestsHttpClient` only |
| Weighted formula authoritative score | **Passed** (static) | Finalize path uses `buildWeightedScoreBreakdown`; override gated by `appraisals.results.override_score` |
| Force-close exact permission | **Passed** (static) | API + model require `appraisals.cycles.force_close`; no coarse manage fallback |
| Assignment revisioning | **Partially tested** | Implemented + migration columns verified; end-to-end reopen UI/API flow not executed |
| Private PDF storage path | **Passed** (static) | New letters write under `WRITEPATH/hrms/appraisals/...`; stream uses `realpath()` containment |
| History verified scope | **Passed** (static) | Reviewer / department-manager / `history.view_all` only; employees see `published\|locked` |
| Permission seeding | **Manual verification required** | Catalog updated; admin grant runs on next roles ensure |
| Frontend redesign | **N/A** | Not modified (by design) |
| DMS module untouched | **Passed** (static) | No DMS controllers/models/services/routes/migrations edited |

## Checkpoint gate notes

1. **Checkpoint 1:** Alias fix (`manualCounts` → `m.user_id`), inventory MD, migration, status maps, weighted score, PHP lint — done.
2. **Checkpoint 2:** Normal close always validates; force-close endpoint; assignment revisioning/supersede — done.
3. **Checkpoint 3:** ERP Requests API + HTTP processor; claim → remote → persist; reconcile; no remote inside long TX — done.
4. **Checkpoint 4:** Private writable letter storage + path validation — done.
5. **Checkpoint 5:** History privacy, privileged permissions, reports retained, this report — done.

## Migration follow-ups observed on MySQL 8

* Review unique `uq_appr_review_assign_type_rev` may need a second apply if duplicates previously blocked creation; duplicate report returned 0 after hardening — index add should be re-checked in ops.
* Action status rows were empty in this database at verify time (normalization statements are idempotent).

## Required ops actions

1. Ensure `ERP_REQUESTS_API_BASE_URL` / `ERP_REQUESTS_API_TOKEN` are set in non-local environments.
2. Re-run roles permission ensure so new privileged keys are seeded and granted to admin/HR roles.
3. Smoke-test: force-close, reopen-with-completed-actions, action process → ERP create → status remains `in_progress`, letter generate under `writable/hrms/appraisals/`.
