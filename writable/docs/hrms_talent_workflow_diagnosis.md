# HRMS Talent Workflow — Diagnosis Report

Generated: 2026-06-26  
Scope: Public Forms → Candidates → Interviews → Offers → Onboarding → Employee List

---

## 1. Route map (Talent / Public / Employee)

### Page routes (HRMS shell partials)

| Route | Controller |
|-------|------------|
| `hrms/admin/page/talent-overview` | `HRMS\HRMSController::page/talent-overview` |
| `hrms/admin/page/talent-hiring-requests` | same pattern |
| `hrms/admin/page/talent-job-openings` | |
| `hrms/admin/page/talent-candidates` | |
| `hrms/admin/page/talent-interviews` | |
| `hrms/admin/page/talent-offers` | |
| `hrms/admin/page/talent-onboarding` | |
| `hrms/admin/page/talent-public-forms` | |
| `hrms/admin/page/talent-employee-sync` | |
| `hrms/admin/page/talent-exit-management` | |
| `hrms/admin/page/recruitment-*` | Legacy recruitment pages (parallel) |

### Talent API routes (all map to `HRMSTalentApiController`)

| Method | Route | Controller method |
|--------|-------|-------------------|
| GET | `hrms/admin/talent/overview` | `overview` |
| GET | `hrms/admin/talent/hiring-requests` | `hiringRequests` |
| POST | `hrms/admin/talent/hiring-requests/create` | `createHiringRequest` |
| POST | `hrms/admin/talent/hiring-requests/approve` | `approveHiringRequest` |
| POST | `hrms/admin/talent/hiring-requests/reject` | `rejectHiringRequest` |
| POST | `hrms/admin/talent/hiring-requests/reopen` | `reopenHiringRequest` |
| POST | `hrms/admin/talent/hiring-requests/convert-to-job` | `convertHiringRequestToJob` |
| GET | `hrms/admin/talent/jobs` | `jobs` |
| POST | `hrms/admin/talent/jobs/create` | `createJob` |
| POST | `hrms/admin/talent/jobs/update` | `updateJob` |
| POST | `hrms/admin/talent/jobs/status` | `changeJobStatus` |
| GET | `hrms/admin/talent/candidates` | `candidates` |
| POST | `hrms/admin/talent/candidates/create` | `createCandidate` |
| POST | `hrms/admin/talent/candidates/move-stage` | `moveCandidateStage` |
| POST | `hrms/admin/talent/candidates/reject` | `rejectCandidate` |
| GET | `hrms/admin/talent/interviews` | `interviews` |
| POST | `hrms/admin/talent/interviews/schedule` | `scheduleInterview` |
| POST | `hrms/admin/talent/interviews/update` | `updateInterview` |
| POST | `hrms/admin/talent/interviews/feedback` | `saveInterviewFeedback` |
| POST | `hrms/admin/talent/interviews/cancel` | `cancelInterview` |
| GET | `hrms/admin/talent/offers` | `offers` |
| POST | `hrms/admin/talent/offers/create` | `createOffer` |
| POST | `hrms/admin/talent/offers/update` | `updateOffer` |
| POST | `hrms/admin/talent/offers/status` | `changeOfferStatus` |
| POST | `hrms/admin/talent/offers/generate-letter` | `generateOfferLetter` |
| POST | `hrms/admin/talent/offers/start-onboarding` | `startOnboardingFromOffer` |
| POST | `hrms/admin/talent/offers/templates/create` | `createOfferTemplate` |
| GET | `hrms/admin/talent/onboarding` | `onboarding` |
| GET | `hrms/admin/talent/onboarding/tasks/(:num)` | `onboardingTasks` |
| POST | `hrms/admin/talent/onboarding/tasks/update` | `updateOnboardingTask` |
| POST | `hrms/admin/talent/onboarding/ready` | `markOnboardingReady` |
| POST | `hrms/admin/talent/onboarding/cancel` | `cancelOnboarding` |
| POST | `hrms/admin/talent/onboarding/verify-efactor` | `verifyOnboardingEfactor` |
| POST | `hrms/admin/talent/onboarding/convert-employee` | `convertOnboardingToEmployee` |
| GET | `hrms/admin/talent/public-forms` | `publicForms` |
| POST | `hrms/admin/talent/public-forms/create-link` | `createPublicFormLink` |
| POST | `hrms/admin/talent/public-forms/cancel` | `cancelPublicFormLink` |
| POST | `hrms/admin/talent/public-forms/review` | `reviewPublicFormSubmission` |
| POST | `hrms/admin/talent/public-forms/convert-candidate` | `convertPublicFormSubmissionToCandidate` |
| POST | `hrms/admin/talent/public-forms/convert-employee` | `convertPublicFormSubmissionToEmployeeVerification` |
| GET | `hrms/admin/talent/public-forms/export` | `exportPublicFormSubmissions` |
| GET | `hrms/admin/talent/lookups` | `lookups` |
| GET | `hrms/public/talent/form/(:segment)` | `HRMSPublicTalentApiController::showForm` |
| POST | `hrms/public/talent/form/(:segment)/submit` | `HRMSPublicTalentApiController::submitForm` |

Duplicate aliases exist under `hrms/admin/api/v1/hrms/talent/*` (refactor block).

### Employee routes (manual add — separate from talent onboarding)

| Method | Route | Controller |
|--------|-------|--------------|
| POST | `hrms/admin/employees/store` | `HRMSEmployeesApiController::storeEmployee` |
| POST | `hrms/admin/employees/verify-efactor` | `verifyEfactorUser` |

---

## 2. Frontend → backend verification

| Page | Endpoints in view | Backend route | Status |
|------|-------------------|---------------|--------|
| `talent-public-forms.php` | list, lookups, create-link, cancel, review, convert-candidate, convert-employee, export | All registered | **OK** |
| `talent-candidates.php` | candidates, lookups, create, move-stage, reject | All registered | **OK** |
| `talent-interviews.php` | interviews, lookups, schedule, update, feedback, cancel | All registered | **OK** |
| `talent-offers.php` | offers, create, update, status, letter, start-onboarding, templates | All registered | **OK** |
| `talent-onboarding.php` | onboarding, tasks, task-update, ready, cancel, verify-efactor, convert-employee | All registered | **OK** |
| `employee-list.php` | employees/store, verify-efactor | Registered | **OK** (manual path only) |

All talent controllers use `safeJson()` → `{ success, message, data }`. No empty HTML responses on API paths when permissions pass.

---

## 3. Database tables (hrms_db) — verified present

| Table | Rows (sample) | Role |
|-------|---------------|------|
| `hrms_public_form_links` | 15 | Shareable form tokens |
| `hrms_public_form_submissions` | 13 | Applicant payloads |
| `hrms_recruitment_candidates` | 15 | Candidate master |
| `hrms_recruitment_applications` | 15 | Candidate ↔ job link |
| `hrms_recruitment_jobs` | 9 | Openings |
| `hrms_recruitment_interviews` | 7 | Interview rounds |
| `hrms_recruitment_offers` | 5 | Offers |
| `hrms_onboarding_records` | 4 | Joining records |
| `hrms_onboarding_tasks` | 27 | Checklist items |
| `hrms_users` | 34 | HRMS employees |

Cross-DB: `factor_db2.users` (eFactor), `erp_db.erp_users`, `erp_db.erp_user_module_access` (via `HRMSEmployeeModel`).

---

## 4. Broken workflow links (root causes)

### B1 — Public form → candidate without job/application

| Field | Detail |
|-------|--------|
| **Page** | Public Forms → Convert Candidate |
| **Action** | `convert()` → POST `public-forms/convert-candidate` |
| **DB** | `hrms_recruitment_candidates`, `hrms_recruitment_applications` |
| **Current** | Works when link `reference_type=job`. Fails silently for `general` / `job_group` multi-job links if applicant did not pick `job_id` in form answers. |
| **Impact** | Candidate appears in Candidates but **no application row** → Interviews require `job_id`; Offers require `job_id`. |
| **Fix** | Resolve `job_id` from submission answers, link `job_ids` in form schema, and link reference; persist `_converted_candidate_id` in submission JSON on success. |

### B2 — `recruitment_job` reference type inconsistency

| Field | Detail |
|-------|--------|
| **Page** | Public form (external) + convert |
| **DB** | `hrms_public_form_links.reference_type` |
| **Current** | Some rows use `recruitment_job` (submission #12). `HRMSPublicTalentModel::getActiveFormByToken()` only joins jobs when `reference_type='job'`, so job title missing on public form. Convert handles `recruitment_job` but public display does not. |
| **Fix** | Treat `recruitment_job` same as `job` in public form model. |

### B3 — Interviews: candidate visible but job not auto-linked

| Field | Detail |
|-------|--------|
| **Page** | Interviews → Schedule Interview |
| **JS** | `schedulePayload()` — no listener on candidate select |
| **Backend** | `scheduleInterview()` requires both `candidate_id` and `job_id` |
| **Current** | Lookups return candidates with `job_id` from latest application, but UI does **not** pre-fill job dropdown. HR often leaves job empty → API error or wrong job. |
| **Fix** | On candidate select, set `job_id` from lookup row. |

### B4 — Candidates page bypasses Offers/Onboarding APIs

| Field | Detail |
|-------|--------|
| **Page** | Candidates drawer |
| **JS** | `nextStages` includes `Move to Onboarding` and `Mark Hired` via `move-stage` |
| **Backend** | `moveCandidateStage()` only updates `candidate_status` — **does not** create `hrms_onboarding_records` or employees |
| **Current** | Candidate shows `onboarding` status but **Onboarding page empty**; `hired` without `hrms_users` row |
| **Fix** | Remove misleading stage jumps; link to Offers (`#talent-offers`) and Onboarding (`#talent-onboarding`) only. Real onboarding via `offers/start-onboarding`. |

### B5 — Offers list shows all candidates

| Field | Detail |
|-------|--------|
| **Page** | Offers → Create Offer |
| **API** | `offers()` returns all candidates (limit 150) |
| **Current** | Screening/new candidates appear in dropdown; offer can be created before interview selection (backend allows). |
| **Fix** | Filter offer-eligible candidates (`selected`, `interview`, `shortlisted`, `offered`, `offer_accepted`) in API or UI. |

### B6 — Re-convert already-converted submission

| Field | Detail |
|-------|--------|
| **Page** | Public Forms |
| **Backend** | `convertPublicFormSubmissionToCandidate()` returns `candidate_id: 0` when `status=converted` |
| **Current** | UI shows success but no link to existing candidate |
| **Fix** | Resolve existing candidate by email/mobile or stored JSON id. |

### B7 — Onboarding / eFactor / Employee path (mostly working)

| Step | Status |
|------|--------|
| Offer accepted → `startOnboardingFromOffer` | **OK** — creates `hrms_onboarding_records` + tasks |
| Checklist → verify eFactor | **OK** — `HRMSEmployeeModel::verifyEfactorUser()` against `factor_db2.users` |
| Create employee | **OK** — `convertOnboardingToEmployee()` → `HRMSEmployeeModel::createEmployee()` + ERP sync |
| **Gap** | Only appears if B4 avoided — direct stage move skips record creation |

### B8 — Employee intake form on Public Forms (by design, not recruitment)

| Field | Detail |
|-------|--------|
| **Page** | Public Forms → Convert Employee |
| **Current** | `convert-employee` for `employee_intake` only — correct for **existing eFactor users**, not recruitment hires |
| **Note** | Per business rules: recruitment should use candidate → onboarding path, not intake |

---

## 5. Data linkage chain (expected vs actual)

```
Public submission
  → convert-candidate → hrms_recruitment_candidates (+ applications if job_id>0)  [B1 if no job]
  → Candidates list (OK)
  → lookups.candidates (OK if not rejected/hired)
  → schedule interview → hrms_recruitment_interviews + application  [B3 UX]
  → feedback selected → candidate_status=selected  (OK)
  → create offer → hrms_recruitment_offers  (OK)
  → offer accepted → offer_accepted  (OK)
  → start-onboarding → hrms_onboarding_records  (OK from Offers only)
  → verify eFactor → main_user_id  (OK)
  → convert-employee → hrms_users + erp_users  (OK)
```

---

## 6. API JSON standard

All `HRMSTalentApiController` actions use `hrmsJsonSuccess` / `hrmsJsonError` via `safeJson()`. Permission failures return JSON (not redirect) on AJAX guard.

---

## 7. Recommended fix scope (minimal)

1. `HRMSTalentModel` — job resolution + re-convert candidate lookup + store converted id in submission JSON  
2. `HRMSPublicTalentModel` — job join for `recruitment_job`  
3. `talent-interviews.php` — auto-fill job from candidate  
4. `talent-candidates.php` — remove fake onboarding/hired stage buttons  
5. `HRMSTalentModel::getLookups` / offers — offer-eligible candidate filter  
6. Optional SQL: none required (all tables exist)

---

## 8. Manual test checklist

1. Create candidate from Public Forms (job-linked link) → appears in Candidates with job  
2. Same candidate in Interviews dropdown → schedule with auto job  
3. Feedback → Selected → appears in Offers create list  
4. Create offer → Accept → Start onboarding from Offers  
5. Onboarding record visible → complete checklist → verify eFactor → create employee  
6. Employee in Employee List; check `erp_db.erp_users` and `erp_user_module_access`  
7. No JS console errors; all responses JSON  

---

## 10. Fixes applied (this pass)

| ID | File | Change |
|----|------|--------|
| B1/B6 | `HRMSTalentModel.php` | `resolveJobIdFromPublicSubmissionRow()`, re-convert candidate lookup, store `_converted_candidate_id` in submission JSON |
| B2 | `HRMSPublicTalentModel.php` | Job join for `recruitment_job` reference type |
| B3 | `talent-interviews.php` | Auto-fill job when candidate selected in schedule modal |
| B4 | `talent-candidates.php` | Removed `move-stage` shortcuts to onboarding/hired; keep navigation links only |
| B5 | `HRMSTalentModel.php` + `HRMSTalentApiController.php` + `talent-offers.php` | `getOfferEligibleCandidates()` for offer create dropdown |

No SQL migration required — existing schema supports the workflow.


```sql
-- After convert
SELECT * FROM hrms_recruitment_candidates WHERE source='public_form' ORDER BY id DESC LIMIT 5;
SELECT * FROM hrms_recruitment_applications WHERE candidate_id = ? ;

-- After interview
SELECT * FROM hrms_recruitment_interviews WHERE candidate_id = ? ;

-- After onboarding start
SELECT * FROM hrms_onboarding_records WHERE offer_id = ? ;

-- After employee create
SELECT * FROM hrms_users WHERE id = ? ;
-- erp_db:
SELECT * FROM erp_users WHERE external_user_id = ? ;
SELECT * FROM erp_user_module_access WHERE erp_user_id = ? ;
```
