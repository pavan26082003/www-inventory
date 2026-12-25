# Recruitment Audit Summary

**Mode:** READ-ONLY (no code, schema, or data changes)  
**Scope:** Current HRMS Recruitment implementation vs intended simplified workflow  
**Stack:** CodeIgniter 4 · PHP 7.4.33 · live `hrms_db` inspected with SELECT-only  
**Date:** 2026-10-02  
**UI evidence:** Onboarding “Upload HR Document” modal screenshot (semi-transparent panel)
**Amendment:** 2026-10-02 follow-up — confirmed CRITICAL missing PreOfferDocumentStorage::storeCandidateDocument / resolveCandidateDocument; production readiness revised to ~55%

---

## Overall Status

| Area | Approx readiness | Meaning |
|------|------------------|---------|
| Workflow completeness | **62%** | Core path designed end-to-end, but **candidate pre-offer document upload is non-functional** (missing storage methods); leftovers and capacity bypasses remain |
| Data integrity | **78%** | Pre-offer / offer / onboarding tables present; historical hiring-request data preserved; some dual-write/legacy paths still reachable |
| Security | **74%** | Token hashing + offer immutability look solid; public rate-limit fail-open; acknowledgement public routes still live |
| Email reliability | **62%** | Milestone policy correct; due processing via opportunistic API tick (`tickDueRecruitmentCommunications`, 5/request) + `process-due`; quiet brands still delay reminders; CLI leftover exists |
| UI/UX | **65%** | Hiring Board / Settings simplified well; Overview CTA + Onboarding modal transparency + leftover hiring-request UI are broken/confusing |
| Employee Master integration | **75%** | Capacity path + Designations write `hrms_headcount_plans`; Recruitment workforce-plan save APIs still writable; error copy still mentions Hiring Requests |
| **Production readiness** | **~55%** | **Blocked for pilot** until candidate document upload storage is implemented; then still needs P0 capacity/legacy cleanup |

---

## What Is Working Correctly

1. **Nav structure (active shell)** — Overview / Hiring / Candidates / Onboarding / Settings in `app/Views/Hrms/index.php`.
2. **Hiring workspace tabs** — `hiring-jobs.php` exposes only **Hiring Board** + **Publishing**; comment states Hiring Requests retired.
3. **Capacity messaging on Board** — Board note directs HR to Employee Master headcount (`hiring/board.php`), not a new Hiring Request.
4. **Direct Open Job from capacity** — `JobOpeningService::createFromApprovedCapacity()` locks plan row, checks `within_plan` / `unallocated_hiring_need`, does not create headcount.
5. **Historical request origin (read-only)** — Job Details labels `approved_request` as “Historical Hiring Request”.
6. **Candidate stage emails (policy)** — `CandidateApplicationService::moveStage()` only enqueues **shortlisted** on pipeline moves; Selection does **not** enqueue `selected`.
7. **Deprecated candidate events** — `RecruitmentCommunicationOutboxService::isDeprecatedCandidateEvent()` cancels `application_stage_changed`, `selected`, `offer_approved`, `acknowledgement_request`, etc. at delivery time.
8. **Interview schedule → stage** — `InterviewWorkflowService` sets `interview_scheduled` and emails `interview_scheduled` / reminders / cancel / reschedule.
9. **Scorecards → completed** — When all panel scorecards submitted, interview marked completed and application stage refreshed.
10. **Pre-offer gate for Offer** — `OfferWorkflowService` calls `PreOfferWorkflowService::assertOfferReady()` on create/upload/send paths.
11. **Secure pre-offer tokens / LOI open** — SHA-256 hashed tokens (`token_hash`), expiry, session exchange via `openPreOffer`; LOI `storeLoi`/`resolve` exist. **Candidate document store/resolve methods are missing** (see Critical #0).
12. **Secure offer response** — Hashed response token; empty `recordPublicResponse` → already recorded; terminal states blocked.
13. **Settings UI simplified** — Application Form + Interview Scorecards only (`setup.php`).
14. **Onboarding intent** — Accepted offer → read-only pre-offer docs → HR uploads (joining/asset/other) → readiness → Create Employee (`onboarding.php` + Phase 5 SQL table present).
15. **Employee handoff** — `RecruitmentEmployeeHandoffService` uses branch/department/designation (not Position/Seat/OrgUnit).
16. **Live schema** — `hrms_recruitment_pre_offer_*`, `hrms_recruitment_onboarding_uploads`, offers, interviews, communication outbox all exist in `hrms_db`.

---

## Critical Issues

### 0. Candidate pre-offer document upload is broken (missing storage methods)
- **Severity:** CRITICAL (functional blocker)  
- **What:** `PreOfferWorkflowService` calls `storeCandidateDocument()` and `resolveCandidateDocument()`, but `PreOfferDocumentStorage` only implements `storeLoi()` and `resolve()`.  
- **Why:** Public candidate upload (`uploadPreOfferDocument`) and any stream that uses `resolveCandidateDocument` will fatally fail (`Call to undefined method`). Pre-Offer Phase 2 (candidate docs → verify → unlock Offer) **cannot complete**.  
- **Files:** `app/Services/HRMS/Recruitment/PreOfferDocumentStorage.php` (incomplete); `PreOfferWorkflowService.php` (~350, ~430).  
- **Confirmed by:** [Audit LOI/offer/onboarding/security](372ff87e-749a-43d5-b284-75357d104f85) + local re-read of storage class.  
- **Fix:** Implement `storeCandidateDocument` + `resolveCandidateDocument` with MIME/size/path/brand parity to LOI + onboarding upload patterns. **Do this before any pilot.**

### 1. Unplanned / exception job create API still capacity-bypass capable
- **Severity:** CRITICAL  
- **What:** `POST hrms/admin/recruitment/jobs/create` → `HiringJobsApiController::createJob()` → `createUnplanned()` or `convertFromRequest()` with intent `jobs.unplanned`. Also openings update / reopen without capacity recheck.  
- **Why:** Privileged callers can open or inflate jobs **without** available Employee Master capacity. Contradicts “if no capacity → manage headcount in Employee Master”.  
- **Files:** `API/V1/HRMS/Recruitment/HiringJobsApiController.php` (`createJob`, `createUnplannedJob`); `JobOpeningService::createUnplanned()`, `updateJobControlled`, `changeStatusControlled`.  
- **Confirmed by:** [Audit hiring capacity/board](1dcf3d9e-6f9d-4c4a-9978-82da4d108659).  
- **Fix:** Disable or re-gate unplanned create; re-check capacity on openings increase and reopen; keep convert-from-historical-request admin-only if needed.

### 2. Capacity rejection copy still tells HR to “Raise a Hiring Request”
- **Severity:** HIGH  
- **What:** `createFromApprovedCapacity()` throws: *“Raise a Hiring Request instead / for additional headcount.”* Board UI correctly says update Employee Master.  
- **Why:** Product regression in operator messaging; can drive people toward retired workflow.  
- **File:** `JobOpeningService.php` (~247–263).  
- **Fix:** Change message to Employee Master headcount management only.

### 3. Overview still promotes Create Hiring Request
- **Severity:** HIGH  
- **What:** `dashboard.php` primary CTA links to `recruitment-hiring-jobs` with tab `requests`. Active Hiring shell only has `board` / `sourcing`.  
- **Why:** Broken / misleading CTA into retired workflow.  
- **File:** `app/Views/Hrms/pages/recruitment/dashboard.php` (~303).  
- **Fix:** Replace with Open Job / Manage Headcount links.

### 4. Full Hiring Request controller surface still loaded
- **Severity:** HIGH (dangerous if re-routed)  
- **What:** `HiringJobsApiController` still implements create/submit/approve/reject/convert/intake/etc. `HiringRequestWorkflowService` + `HiringRequestModel` still constructed from base API. Page view `hiring/hiring-requests.php` still full CRUD UI. Canonical `hiring-requests/*` routes appear **removed**, but methods remain. Recruitment V2 routes still expose request create/update/action.  
- **Why:** Accidental re-enablement or V2 entry can mutate live demand/plan. Historical tables (`hrms_hiring_requests`) correctly preserved.  
- **Classify leftovers:**  
  - Service/model/table → **A** historical compatibility  
  - `hiring-requests.php` view + controller methods without routes → **B/C** (dead UI, live code)  
  - V2 `recruitment-v2/hiring/requests/*` → **C/D** if still reachable from any shell  
- **Fix:** Soft-disable mutating endpoints; keep GET historical detail if needed; strip nav/CTAs.

### 5. Onboarding Upload modal visually broken (confirmed screenshot)
- **Severity:** HIGH (UX)  
- **What:** Upload HR Document panel is semi-transparent; page title/cards bleed through. Local CSS intends opaque `background:var(--r-card)` and backdrop blur (`onboarding.php` `.ros-modal` / `.ros-modal-backdrop`), but runtime compositing/theme variable makes panel see-through.  
- **Why:** Looks unfinished; hurts trust; hard to read form fields.  
- **File:** `app/Views/Hrms/pages/recruitment/onboarding.php` (modal markup ~117–128, CSS ~134).  
- **Fix:** Force opaque solid background (`#fff` / `var(--ems-surface)`), raise modal stacking above drawer reliably, verify `--hrms-card-bg` is not translucent under shell.

### 6. Scheduled reminders only partially reliable
- **Severity:** HIGH  
- **What:** Reminders enqueue with `_scheduled_at`. Delivery via (a) opportunistic `RecruitmentBaseApiController::tickDueRecruitmentCommunications()` (5 rows per guarded API call), (b) `POST .../communications/process-due`, or (c) leftover CLI `recruitment:communications`.  
- **Why:** Quiet brands / overnight windows can delay T−24h / T−1h / joining / offer-expiry emails until someone uses Recruitment. Product preference rejects CLI as primary.  
- **Confirmed by:** [Audit candidate/interview/email flow](609a3e1b-1b46-4438-b5f4-7a8788f1d005).  
- **Fix:** External schedule hitting controller `process-due`; keep tick as backup; quarantine CLI.

### 7. Stage skip API still allows workflow jumps
- **Severity:** HIGH  
- **What:** `applications/stage` still accepts arbitrary stage with `applications.skip_stage` + reason (`CandidatePipelineApiController` + `moveStage`).  
- **Why:** Can select without interview path if skip permission granted (often HR admin). Primary UI is action-driven, but API is not fully locked.  
- **Fix:** Restrict skip to historical/admin recovery only; block `selected` unless interview_completed/final_review unless explicit override permission.

---

## Workflow Gaps

| Gap | Status |
|-----|--------|
| No capacity → Employee Master only | **PARTIAL** — Board OK; exception API + error string still Hiring Request oriented |
| Action-driven candidate UI | **PASS** for primary buttons; stage endpoint leftover |
| Under Review as first-class action | **PARTIAL** — KPI shows Screening/legacy; move to shortlisted skips explicit under-review step |
| Selected → Pre-Offer → Offer lock | **PASS** server-side assertOfferReady |
| HRMS must not generate LOI/Offer | **PASS** for new flow (upload PDF); historical generate/preview routes still exist |
| Settings only Form + Scorecards | **PASS** UI; APIs for offer-template / onboarding-letter / communication save still routed |
| Manual Messages removed | **PASS** (no active composer found on pipeline); communication history/retry remain |
| Acknowledgement letters retired | **PARTIAL** — public acknowledgement routes still registered |

---

## UI/UX Problems

1. **Onboarding Upload modal transparency** (screenshot) — CRITICAL/HIGH UX.  
2. **Overview “Create Hiring Request”** — dead/wrong destination.  
3. **Leftover views** — `hiring/hiring-requests.php`, `hiring/job-openings.php` still speak Hiring Request / unplanned exception language; not primary tabs but confusing if deep-linked.  
4. **Candidates KPI “Under Review”** labeled as legacy screening — terminology drift.  
5. **Drawer + modal stacking** on Onboarding — drawer `z-index:1100`, modal `1200` (OK in CSS); transparency still breaks perception of focus.  
6. **Interview modal** — pipeline has scroll lock helpers; separate Interviews workspace needs visual QA on mobile (not fully screenshot-verified here).

---

## Security Findings

| Finding | Severity | Notes |
|---------|----------|-------|
| Pre-offer tokens stored as SHA-256 hash | Positive | `PreOfferModel::resolveToken` |
| Offer response tokens hashed; double-response blocked | Positive | `OfferWorkflowService::publicResponse` |
| Verified/NA documents not replaceable by candidate | Positive (logic) | Guard in `uploadCandidateDocument`; **upload itself currently fatals** before guard matters |
| Candidate document storage methods missing | CRITICAL | `PreOfferDocumentStorage` lacks `storeCandidateDocument` / `resolveCandidateDocument` |
| Rate limit helper on public pre-offer | Positive | throttler in `RecruitmentPublicApiController` |
| Public acknowledgement endpoints still live | MEDIUM | `acknowledgement/(:segment)` — retired product surface |
| Recruitment V2 public apply routes still live | MEDIUM | parallel stack `recruitment-v2/*` |
| Document download authorization | Needs continued review | Admin pre-offer/onboarding file routes must stay brand+permission scoped (pattern present; full IDOR matrix not runtime-probed) |
| Stage skip permission | MEDIUM | privilege escalation of workflow |
| CLI worker with SMTP delivery | LOW/INFO | secrets should remain in env/config — no hardcoded SMTP found in outbox service path reviewed |

---

## Email / Communication Findings

**Working milestone design (code):**
- Application Received (intake path — verify templates active in DB per brand)
- Shortlisted (enqueued on stage move)
- Interview scheduled / rescheduled / cancelled / reminders
- Rejected
- LOI / document request & correction (pre-offer send paths)
- Offer sent / accepted / declined
- Joining reminder (queued when onboarding starts)

**Correct suppressions at send:** `application_stage_changed`, `selected`, `offer_approved`, `acknowledgement_request`, etc.

**Risks:**
1. Old **pending** outbox rows for deprecated events cancel only when processed — until `processDue` runs they remain pending.  
2. **Duplicate queue** mitigated by event versioning; still possible if two code paths enqueue same milestone with different versions.  
3. **CLI command exists** (`recruitment:communications`) despite product preference for controller/service-only — treat as **C** leftover; prefer HTTP `process-due`.  
4. Reminders partially covered by `tickDueRecruitmentCommunications` on guarded Recruitment APIs (max 5/request); **no guarantee** when nobody uses Recruitment overnight.

---

## Database / Migration Findings

**Present in `hrms_db` (PASS):**  
pre_offer_cases/documents/tokens, onboarding_uploads, offers, interviews, communication_*, hiring_requests (historical), headcount_plans.

**SQL files found in app/Databases:**
1. `hrms_recruitment_pre_offer_phase3_20261001.sql` — additive review columns (**PASS**, order-dependent after Phase 1/2)  
2. `hrms_recruitment_onboarding_phase5_20261001.sql` — `hrms_recruitment_onboarding_uploads` (**PASS**)

**Gap:** Phase 1/2 pre-offer base CREATE scripts not found beside Phase 3 in `app/Databases/` (tables already exist in DB — **ORDER-DEPENDENT / historical apply elsewhere**).

**Recommended apply order for new environments:**
1. Core recruitment schema (jobs/candidates/applications/interviews/offers/comms)  
2. Pre-offer Phase 1 (cases + documents + LOI fields)  
3. Pre-offer Phase 2 (tokens)  
4. Pre-offer Phase 3 (`hrms_recruitment_pre_offer_phase3_20261001.sql`)  
5. Onboarding Phase 5 (`hrms_recruitment_onboarding_phase5_20261001.sql`)

Do **not** drop `hrms_hiring_requests` or acknowledgement tables.

---

## Legacy / Dead Code Findings

| Item | Class |
|------|-------|
| `hrms_hiring_requests` table + `HiringRequestWorkflowService` | **A** historical |
| Job origin `approved_request` display | **A** |
| `hiring/hiring-requests.php` full UI | **C** (orphaned page; endpoints mostly unrouted) |
| `HiringJobsApiController` request mutate methods | **B/D** (callable if routes restored) |
| `recruitment-v2/hiring/requests/*` routes | **C/D** |
| Requests-module path that can still create `hiring_request` | **C/D** (outside Recruitment nav; still mutable) |
| `jobs/create` unplanned + convert | **D** active bypass |
| `PreOfferDocumentStorage` incomplete vs workflow callers | **D** (broken happy path) |
| `workforce-plan/save` under Recruitment routes | **C** (Employee Master also has headcount-plan routes — prefer single authority) |
| `RecruitmentCommunicationsWork` CLI | **C** vs product preference |
| Setup APIs: offer-template / onboarding-letter / communication save | **B/C** UI removed, routes remain |
| Public acknowledgement routes | **C** |
| `RecruitmentV2` models/controllers/public | **B/C** parallel stack |
| Stage endpoint free-form move | **C** for normal UX, **D** with skip permission |

---

## End-to-End Flow Matrix

| Step | Status | Evidence | Problem |
|------|--------|----------|---------|
| 1. EM has approved vacancy | PASS | `hrms_headcount_plans` + WorkforcePlanningService | |
| 2. HR opens job | PASS | `create-from-capacity` + Board Open Job | Unplanned create still alternative |
| 3. Candidate applies | PASS | public form/job routes | V2 parallel apply exists |
| 4. Application Received email | PARTIAL | template registry event exists | Depends on active template + intake enqueue |
| 5. HR reviews | PASS | pipeline actions | |
| 6. Shortlist | PASS | action-driven UI + moveStage shortlisted email | |
| 7. Shortlisted email | PASS | enqueue `shortlisted` | |
| 8. Schedule Interview | PASS | InterviewWorkflowService | |
| 9. Interview email | PASS | `interview_scheduled` | |
| 10. Interview completed | PASS | all scorecards → markCompleted | Manual complete path less clear |
| 11. HR selects | PASS | SelectionDecisionService | |
| 12. No Selected email | PASS | no enqueue + deprecated cancel | |
| 13–16. Pre-Offer prepare/upload/send | PASS | PreOfferWorkflowService + APIs | |
| 17. Candidate LOI + link | PASS | public pre-offer + hashed token | |
| 18. Candidate uploads | **FAIL** | calls missing `storeCandidateDocument` | **Critical blocker** |
| 19–21. Reject / correction / reupload | **FAIL / PARTIAL** | review logic OK; upload/stream broken | depends on #18 |
| 22. Verify all | PARTIAL | offerReady gate exists | cannot reach without #18 |
| 23. Offer unlocks | PARTIAL | assertOfferReady | blocked until docs verified via #18 |
| 24–25. Upload/send Offer PDF | PASS | uploadOfferLetter + sendOffer | Historical generate routes remain |
| 26–27. Secure accept | PASS | publicResponse immutable | |
| 28. Onboarding available | PASS | offer_accepted → onboarding APIs | |
| 29. Pre-offer docs read-only | PASS | onboarding pre-offer endpoints | |
| 30. HR Joining/Asset upload | PASS / UI FAIL | upload API + categories | Modal transparency |
| 31. Readiness | PASS | RecruitmentReadinessService | |
| 32–33. Create Employee / EM | PASS | RecruitmentEmployeeHandoffService | |
| 34. Counts reconcile | PARTIAL | WorkforcePlanningService formulas documented in service | Need live UAT on multi-job same designation |

---

## Negative Test Matrix

| Case | Status | Notes |
|------|--------|-------|
| A. Open job with no capacity | PASS (capacity path) / FAIL (unplanned API) | createFromApprovedCapacity blocks; createUnplanned can proceed |
| B. Reject before interview | PASS | reject API + email |
| C. Selected but Pre-Offer incomplete | PASS | assertOfferReady blocks offer |
| D. Prepare Offer before verified | PASS | same gate |
| E. Replace verified document | PARTIAL | blocked server-side in code; cannot UAT while upload fatals |
| F. Expired/invalid token | PASS | resolveToken checks hash/expiry/status |
| G. Another candidate’s file URL | NOT VERIFIED (runtime) | needs IDOR probe; design uses case/app binding; stream also calls missing `resolveCandidateDocument` |
| H. Accept twice | PASS | empty recordPublicResponse |
| I. Decline after accept | PASS | terminal state checks |
| J. Create employee twice | PARTIAL | handoff checks existing user linkage; needs UAT |
| K. Email fails after HR action | PASS pattern | action commits; delivery post-commit; retry endpoints exist |
| L. Reminder due, nobody in Recruitment | PARTIAL | opportunistic API tick (5/req) helps only when Recruitment APIs are hit; idle brands still need external `process-due` |

---

## Recommended Fix Order

### P0 — Must fix before further development
0. **Implement `storeCandidateDocument` + `resolveCandidateDocument`** in `PreOfferDocumentStorage` (pilot blocker).  
1. Kill/disable **unplanned job create** / openings inflation / reopen without capacity recheck.  
2. Fix capacity error strings → Employee Master only.  
3. Remove/replace Overview **Create Hiring Request** CTA; audit Requests-module hiring_request create path.  
4. Fix Onboarding upload modal **opaque panel** (screenshot bug).  
5. Soft-disable Hiring Request **mutating** APIs (keep historical read); gate Recruitment `workforce-plan/save` if Designations is sole editor.  

### P1 — Must fix before client pilot
6. Schedule **process-due** via controller (document + implement ops hook); quarantine CLI preference.  
7. Harden stage skip; ensure Select requires interview completion without casual skip.  
8. Hide/disable Setup APIs still mutating letter/ack/comms templates if unused.  
9. Retire or gate public acknowledgement + clarify V2 public routes.  
10. Live UAT of full happy path + negative A/G/J/L on a brand with real SMTP.

### P2 — Cleanup / UX
11. Remove or archive dead views (`hiring-requests.php`, obsolete job-openings wording).  
12. Terminology cleanup (Under Review vs Screening).  
13. Interview modal responsive polish.  

### P3 — Historical cleanup later
14. Document-only retention of hiring_request tables/services.  
15. Optional archival of RecruitmentV2 stack once traffic zero.  
16. Cancel/cleanup old deprecated outbox rows in bulk (non-destructive status update).

---

**STOP.** No implementation performed. Awaiting approval on which P0/P1 items to execute first.
