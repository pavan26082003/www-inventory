# Recruitment Phase 1 Architecture

**Date:** 2026-07-23  
**Backup:** `writable/backup/recruitment-phase1-20260723-113640/`  
**Status:** Implementation in progress (approved plan + corrections)

---

## Previous architecture

| Layer | State |
|-------|--------|
| UI | Partial `#recruitment-hiring-jobs` workspace; broken embeds to flat `talent-hiring-requests` / `talent-job-openings` |
| Headcount | `hrms_headcount_plans` with `required_headcount` used as plan authority; UI labeled Headcount Plan |
| Hiring requests | Direct create→`submitted`; approve from submitted; convert without intake |
| Jobs | `createJob` allowed open jobs without request; capacity used `openings - hired_count` only |
| APIs | Monolithic `HRMSTalentApiController` + `HRMSTalentModel` |
| Permissions | Scattered OR lists; hiring writes OK, but no centralized resolver |

---

## New canonical architecture

```
Workforce Plan (planned_headcount)
        ↓
Hiring Request (draft → submitted → under_review → approved | returned | rejected)
        ↓
Hiring Intake (first-class manager/recruiter/date + intake_json)
        ↓
One Job Opening (idempotent convert; 1:1)
        ↓
Open / Publish
        ↓
Sourcing (existing source links)
```

**Canonical workspace:** `#recruitment-hiring-jobs`  
**Tabs:** Workforce Plan | Hiring Requests | Job Openings | Sourcing  
**Legacy hashes:** rewrite via `RECRUITMENT_HASH_REWRITE` (unchanged pattern)

### ACTIVE vs COMPATIBILITY vs LEGACY

| Item | Classification |
|------|----------------|
| `recruitment/hiring-jobs.php` + nested embeds | ACTIVE |
| `talent/hiring-requests.php`, `talent/job-openings.php`, `headcount-plan.php`, `recruitment/sourcing.php` | ACTIVE (embedded) |
| `#talent-hiring-requests`, `#talent-job-openings`, `#headcount-plan`, `#recruitment-jobs` | COMPATIBILITY aliases |
| `HRMSTalentApiController` routes | ACTIVE façade |
| `Services/HRMS/Recruitment/*` | ACTIVE domain logic |
| `HRMSRecruitmentModel` / dead controllers in backup | LEGACY / UNUSED for this UI |
| Root `Views/Hrms/...` duplicates | LEGACY (not served) |

---

## Approved corrections (implementation rules)

### 1. Workforce Plan fields

- **Canonical:** `planned_headcount` = Approved / Planned Workforce Headcount  
- **Optional:** `minimum_headcount` = Minimum Operating Headcount  
- **Legacy:** `required_headcount` preserved; backfilled into `planned_headcount` where planned was 0 and required > 0  
- Production snapshot (pre-change): 1 plan, required=5, planned=5, diverge=0  

### 2–3. Mutually exclusive capacity

Per job (`open`/`paused`):

```
joined_seats     = max(hired_count, count(accepted offers with onboarding completed))
joining_seats    = min(accepted_not_joined, openings - joined_seats)
recruiting_seats = max(0, openings - joined_seats - joining_seats)
```

Aggregate for a scope:

```
unallocated =
  planned_headcount
  - active_employees
  - joining_soon          (sum joining_seats)
  - remaining_recruiting  (sum recruiting_seats)
  - pending_request_vacancies  (not converted; no job row)
```

**Sources**

| Bucket | Tables / statuses |
|--------|-------------------|
| Active | `hrms_users` `user_type=employee` `status=active` |
| Joining | `hrms_recruitment_offers.offer_status=accepted` AND onboarding missing or NOT IN (`completed`,`cancelled`) |
| Joined from offers | accepted + onboarding `completed` |
| Recruiting | derived per job as above; jobs `status IN ('open','paused')` |
| Pending requests | `hrms_hiring_requests` status IN (`submitted`,`under_review`,`approved`) AND status ≠ `converted_to_job` AND NO row in `hrms_recruitment_jobs` with matching `hiring_request_id`; `hiring_type=new_position` only for plan arithmetic |

### 4. Cancelled

- Normal reopen: `rejected → submitted` only  
- `cancelled` terminal; separate privileged `restore_cancelled`

### 5. Return

- Storage: `status=draft` + return metadata  
- UI label: **Returned for Changes**  
- Preserve return history after resubmit (`return_history_json`)

### 6. Intake

First-class on request (and copied once to job at convert):  
`hiring_manager_user_id`, `recruiter_user_id`, `target_hire_date`  
Plus `intake_json` (workflow, stages, criteria, sourcing notes).  
Save Draft / Complete Intake. After convert: intake is historical snapshot.

### 7. Exceptions

- `hiring_exception` — recruit above plan; does **not** change plan  
- `plan_increase` — intended permanent increase; apply only via explicit audited action  

### 8–14. Other locked rules

Replacement validation; job capacity helpers (offer-accept enforcement deferred); material job change override/re-review; centralized permission resolver; server-side scope; approved request core fields locked; 1 request → 1 job.

---

## Services / routes

```
app/Services/HRMS/Recruitment/
  RecruitmentPermissionResolver.php
  WorkforcePlanningService.php
  HiringRequestWorkflowService.php
  JobOpeningService.php
```

Façade endpoints remain under `hrms/admin/talent/*` with new actions added for submit/start-review/return/intake/unplanned/restore.

---

## Permission model

Resolver maps intent → `recruitment.*` + legacy `talent.*` / `recruitment.manage` compatibility.  
**Never** `talent.view` alone for writes.
