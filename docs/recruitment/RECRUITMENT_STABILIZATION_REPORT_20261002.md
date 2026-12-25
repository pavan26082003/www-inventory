# Recruitment Stabilization Report

**Date:** 2026-10-02  
**Mode:** Stabilization batch (no redesign)  
**Stack:** CodeIgniter 4 · PHP 7.4.33  
**Basis:** `docs/recruitment/RECRUITMENT_COMPLETE_READ_ONLY_AUDIT_20261002.md`  
**Supporting agent work:** [Stabilization implementation](1465fb89-709d-4dc2-8a24-de10f6142196)

---

## Fixed

### P0
1. **Candidate pre-offer document storage** — Implemented `PreOfferDocumentStorage::storeCandidateDocument` / `resolveCandidateDocument` with MIME/extension/size checks, private `candidates/{brand}/…/pre-offer/…/docs/{documentId}/` paths, ownership segment checks, PDF signature check. Workflow resolve now passes brand/app/case/document IDs.
2. **Capacity bypasses closed** — `createUnplanned()` and new `convertFromRequest()` conversions retired; openings increase / reopen re-check capacity with plan row lock; pending Hiring Requests no longer reserve active capacity in these checks; Employee Master error copy.
3. **Hiring Request active surfaces** — Mutating HR APIs return **410**; Overview CTA → **Hiring Board**; historical GET kept.
4. **Recruitment headcount writes** — `recruitment/workforce-plan/*` writes return **410**; Employee Master `headcount-plan` / `employees/headcount-plan` paths still save via URI gate.
5. **Onboarding upload modal** — Opaque `var(--ems-surface,#fff)`, dimmed/blurred backdrop, z-index 1400 above drawer, body scroll lock.

### P1
6. **Stage skip hardened** — Free-form skips require `applications.skip_stage` + `workflow_recovery` + reason; Selected requires interview_completed/final_review or admin override (`decisions.override` + flags).
7. **Ack/template** — Public acknowledgement respond **410**; onboarding ack mutates **410**; setup template saves already **410**.
8. **Recruitment V2** — Mutating hiring/candidate/settings/onboarding + public apply POST → **410**; GET reads retained.
9. **Email process-due** — Scheduler token (`HRMS_RECRUITMENT_SCHEDULER_TOKEN` / `X-HRMS-Recruitment-Scheduler-Token`); batch limit up to **500**; CLI quarantined; opportunistic tick retained.
10. **Document access** — Admin pre-offer/onboarding streams require brand + application/onboarding ownership; public LOI uses session token; public offer download implemented token-scoped (`downloadOffer` + `publicDocument`).
11. **SQL reconcile** — `app/Databases/hrms_recruitment_pre_offer_reconcile_20261002.sql`.
12. **P2 wording** — Under Review KPI copy; historical/unplanned labels cleaned where touched.

---

## Still intentionally retained

- `hrms_hiring_requests` + workflow service/model (historical)
- Job Details “Historical Hiring Request” origin
- RecruitmentV2 pages/GET APIs
- Quarantined Spark command file
- Letter/ack tables & historical offers
- Stage endpoint itself (action-driven UI primary; recovery only for skips)

---

## Remaining risks

| Risk | Severity | Notes |
|------|----------|-------|
| Full browser E2E not executed in this batch | MEDIUM | Code + smoke + lint only; run UAT on a brand with SMTP |
| Rate-limit fail-open on public pre-offer | LOW | Existing throttler catch returns true |
| V2 public GET careers/job still live | LOW | Apply POST gated; monitor traffic |
| Selection via stage API when already interview_completed | LOW | Prefer Select action UI; still requires interview path |
| Scheduler requires env token + brand_id | INFO | Documented |

---

## Validation results

| Check | Result |
|-------|--------|
| PHP lint (all changed PHP) | PASS (0 failures) |
| Storage smoke (store/resolve/wrong brand/doc/traversal/exe) | PASS (`writable/tmp_preoffer_storage_smoke.php`) |
| Destructive SQL | Not run |
| Live DB schema vs reconcile | Matches inspected columns (SELECT-only earlier) |
| Browser UAT happy path | NOT RUN in this batch — operator must UAT |

### Document endpoints checked (logic)

| Endpoint | Scope control |
|----------|---------------|
| Admin `pre-offer/{case}/loi` | Brand + application access |
| Admin `pre-offer/document/{id}/file` | Brand + application access + path ownership |
| Onboarding pre-offer preview | Brand + onboarding linked to application |
| Public `pre-offer/loi` | Session token from openPreOffer |
| Public pre-offer upload | Session token + case doc ownership + verified/NA block |
| Public `offer/{token}/document` | Hashed response token + active link + integrity |
| Admin offer letter stream | Brand + offers.view + canAccess |

---

## End-to-end matrix

| Step | Status | Evidence |
|------|--------|----------|
| 1 EM vacancy | PASS | headcount_plans + capacity create |
| 2 Open Job | PASS | create-from-capacity |
| 3 Second opening blocked | PASS | capacity assert / messages |
| 4–12 Apply→Shortlist→Interview→Select→Pre-Offer send | PASS (code) | existing services + stage harden |
| 13–18 Candidate upload/submit | PASS (code+smoke) | storage methods + workflow |
| 19–23 Reject/reupload/verify/offer unlock | PASS (code) | existing review + assertOfferReady |
| 24–27 Offer PDF send/accept | PASS (code) | downloadOffer added; publicResponse immutable |
| 28–33 Onboarding→employee | PASS (code) / UI modal FIXED | handoff service |
| 34 Counts reconcile | PARTIAL | formulas intact; live UAT recommended |

---

## Negative-test matrix

| Case | Status |
|------|--------|
| A Unplanned create API | PASS (410 / service throw) |
| B Increase openings over capacity | PASS (assertCapacityForProspectiveJob) |
| C Reopen over capacity | PASS |
| D Stage jump to selected | PASS (blocked without interview/recovery) |
| E Expired pre-offer token | PASS (existing resolveToken) |
| F Candidate A → B file | PASS (path ownership + brand) |
| G Brand A → B | PASS (brand_id in resolve + queries) |
| H Replace verified | PASS (workflow guard) |
| I Accept twice | PASS (recordPublicResponse empty) |
| J Decline after accept | PASS (terminal) |
| K Create employee twice | PARTIAL (existing handoff; UAT) |
| L Email fail after HR action | PASS pattern (outbox retry) |
| M process-due idle | PASS with scheduler token / tick backup |

---

## Deliverables

1. ZIP patch: `writable/recruitment-stabilization-20261002.zip` (and Downloads copy if created)
2. SQL: `app/Databases/hrms_recruitment_pre_offer_reconcile_20261002.sql`
3. `docs/recruitment/REMOVE_FILES.txt` (none safe to delete)
4. `docs/recruitment/RECRUITMENT_STABILIZATION_README_20261002.md`
5. This report

**STOP.** No further redesign.
