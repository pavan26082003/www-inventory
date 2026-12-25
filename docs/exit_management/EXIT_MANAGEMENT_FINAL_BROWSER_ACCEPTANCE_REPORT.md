# Exit Management — Final Strict Authenticated Browser Acceptance Report

**Date:** 2026-08-07  
**Prefix:** `EXIT-BROWSER-UAT-20260807`  
**Project:** `C:\Program Files\Ampps\www`  
**Evidence folder:** `writable/exit-management-browser-uat/`  
**Fixture setup:** `tests/exit_management/setup_exit_browser_uat_fixtures.php`  
**Fixture cleanup:** `tests/exit_management/cleanup_exit_browser_uat_fixtures.php`

---

## 1. Final verdict

```text
REQUIRES UI FIXES
```

Interactive Cursor browser sessions were established for Employee, Manager, HR Ops, and No-Exit personas. A real resignation happy path was **clicked** through to `offboarding_active`, and several Exit-owned UI defects were fixed during the run.

This cannot be declared **PASS** under the non-negotiable rule: many required workflows remain **UI NOT_RUN** (Clearance Owner end-to-end, waiver, interview privacy round-trip, documents, withdrawal, hold/resume, management-initiated type screens, Insights, Audit, Settings deny, completion-blocker UX, full light/dark matrix). Those were not claimed as UI PASS.

Automated regressions remain green after cleanup.

---

## 2. Browser persona summary

| Persona | Login | Navigation | Required workflow clicked | Forbidden controls tested | Result |
| --- | --- | --- | --- | --- | --- |
| Employee | UI PASS (`/signin` → HRMS bridge) | My Exit only under Exit | Resignation create + open case | No Approve/Hold/Complete in caps; HR fields disabled in create after fix | PARTIAL — privacy network PASS; interview/docs NOT_RUN |
| Manager | UI PASS | My Exit + Case Queues | Queue + Manager review submit | Approve endpoint attempt from manager session (negative) | PARTIAL — review UI PASS; resume/hold NOT_RUN |
| HR Ops | UI PASS | Overview, Queues, Offboarding, Settlement (no Setup) | HR review, notice save, Approve, Start offboarding, Settlement page | — | PARTIAL — core path UI PASS; waiver/docs/interview NOT_RUN |
| HR Admin | NOT_RUN (dedicated browser session) | — | — | — | NOT_RUN |
| Clearance Owner | NOT_RUN | — | — | — | NOT_RUN |
| No Exit | UI PASS | Exit Management **absent** | Direct HRMS load | No Exit nav | PASS |

---

## 3. Click evidence matrix

| Workflow | Persona | Actually clicked? | Evidence | Result |
| --- | --- | ---: | --- | --- |
| Login / logout | Emp/Mgr/HR Ops/No Exit | Yes | Live sessions | UI PASS |
| Employee nav | Employee | Yes | `screenshots/01-…` | UI PASS |
| My Exit empty | Employee | Yes | `screenshots/02-…` | UI PASS |
| Resignation create | Employee | Yes | `screenshots/03–04-…`; case `EXIT-2026-000253` | UI PASS |
| Employee case open | Employee | Yes | `screenshots/05-…` | UI PASS |
| Employee network privacy | Employee | Yes | Workspace XHR inspected in-session | UI PASS |
| Manager nav / queue | Manager | Yes | `screenshots/06–07-…` | UI PASS |
| Manager review | Manager | Yes | `screenshots/08-…`; DB review id 50 | UI PASS |
| HR Ops nav / decision | HR Ops | Yes | `screenshots/09-…` | UI PASS |
| Notice plan save | HR Ops | Yes | Notice → `confirmed`; readiness cleared | UI PASS |
| Approve exit | HR Ops | Yes | Status → `notice_active` | UI PASS |
| Start offboarding | HR Ops | Yes | Status → `offboarding_active` | UI PASS |
| Settlement page | HR Ops | Yes | `#exit-settlement-documents` honest subtitle | UI PASS |
| No-Exit nav | No Exit | Yes | `hasExit:false` | UI PASS |
| Withdrawal | — | No | — | **NOT_RUN** |
| Hold / Resume | — | No | — | **NOT_RUN** |
| KT create/confirm | — | No | — | **NOT_RUN** |
| Clearance owner tasks | — | No | — | **NOT_RUN** |
| Waiver | — | No | — | **NOT_RUN** |
| Interview privacy round-trip | — | No | — | **NOT_RUN** |
| Document release/ack | — | No | — | **NOT_RUN** |
| Exit-type UI sweep | — | No | — | **NOT_RUN** |
| Insights / Audit / Settings | — | No | — | **NOT_RUN** |
| Completion blockers UI | — | No | — | **NOT_RUN** |
| Light/dark full matrix | Partial dark only | Partial | Employee/Manager/HR in dark | **NOT_RUN** (full) |

---

## 4. Visibility matrix (browser-observed)

| Area | Employee expected/actual | Manager expected/actual | HR Ops expected/actual | No Exit | Result |
| --- | --- | --- | --- | --- | --- |
| My Exit | Yes/Yes | Yes/Yes | No / not primary | No/No | PASS |
| Case Queues | No/No | Yes/Yes | Yes/Yes | No/No | PASS |
| Overview | No/No | No/No | Yes/Yes | No/No | PASS |
| Offboarding Work | No/No | No/No | Yes/Yes | No/No | PASS |
| Settlement & Closure | No/No | No/No | Yes/Yes | No/No | PASS |
| Exit Setup | No/No | No/No | No/No | No/No | PASS |
| Approve / Hold | No / not shown | No / not shown | Yes / shown when ready | — | PASS (observed) |
| Complete | No | No | gated | — | NOT_RUN complete attempt |

---

## 5. Privacy / network matrix (Employee browser session)

| Field / risk | Returned to employee browser? | Result |
| --- | --- | --- |
| HR confidential interview notes | Not present in this session’s workspace (interview not exercised this run) | NOT_RUN for interview round-trip |
| `rehire_note` | `null` in workspace row | PASS |
| `confidentiality` | `standard` only | PASS |
| Capability flags Approve/Hold/Complete | all false | PASS |
| Raw `responses_json` secret | N/A this session | NOT_RUN |
| Restricted documents | N/A this session | NOT_RUN |
| Another employee case | Not opened; prior harness still green | Supporting only |

---

## 6. Exit type UI review

| Type | Browser create/open | Result |
| --- | --- | --- |
| Resignation | Yes — full path | UI PASS labels |
| Termination … Administrative | Not clicked | **NOT_RUN** |

Source already includes death/redundancy labels from prior work; browser type sweep incomplete.

---

## 7. UX findings

| ID | Severity | Finding | Resolution |
| --- | --- | --- | --- |
| UX-01 | P1 | Employee create modal exposed HR exit types / rehire / confidentiality | Fixed: self-create modal → “Start resignation”, admin fields hidden, skip HR step |
| UX-02 | P1 | Manager case hero showed “No workflow action available” despite Decision form | Fixed: hero CTA “Submit manager review” / “Submit HR review” when pending |
| UX-03 | P2 | “Start resignation” remained after active case | Fixed: hide create when self has active case |
| UX-04 | P2 | Stale “Submit HR review” after HR already submitted | Fixed: gate CTA on readiness flags |
| UX-05 | P3 | Employee statement card can show “No submitted input” while reason exists | Documented; not fully fixed this run |
| UX-06 | P3 | My Exit filters still expose org-wide stage/type/rehire controls | Documented |

---

## 8. Defects fixed

| ID | Severity | Persona | Page | Expected | Actual | Root cause | File | Fix | Browser retest |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BR-01 | P1 | Employee | Create modal | Resignation-only self form | Full HR create form | `data-admin-create-field` unused | `app/Views/Hrms/pages/exit/dashboard.php` | `applyCreateModalPersona()` | UI PASS after reload |
| BR-02 | P1 | Manager | Case hero | Manager review CTA | “No workflow action” | `actionButtons` omitted manager/HR review | same | Added decision CTAs | UI PASS (Decision submit) |
| BR-03 | P2 | Employee | My Exit | Hide create when active | Button remained | capability only | same | Hide when `activeRows()>0` for self | Needs retest after cleanup |
| BR-04 | P2 | HR Ops | Case hero | Hide Submit HR when done | Button persisted | CTA not gated | same | Gate on readiness | Partial |

---

## 9. Console / network

| Item | Notes |
| --- | --- |
| Expected denies | Manager must not approve; employee complete deny (prior harness) |
| Unexpected 5xx during clicked flows | None observed |
| Approve modal / offboarding confirm | Temporary disabled Confirm while request in flight — OK |
| Screenshot path quirks | Some captures landed under Cursor temp; project folder used when available |

---

## 10. Real-data scope

| Item | Observation |
| --- | --- |
| Manager relationship | UAT employee/manager linked via `department_id=1` + `manager_user_id` |
| Manager queue | Showed only the UAT employee resignation (1 case) |
| Scope model | UI copy: “authoritative workforce structure” (department manager + reporting relation) |
| Brand isolation | Cross-brand case deny remains covered by automated harness; browser cross-brand NOT_RUN this slice |
| Unauthorized rows | No extra cases observed in manager queue |

---

## 11. External dependencies

| Dependency | Browser observation | Exit defect? |
| --- | --- | --- |
| Finance/Payroll | Settlement page states owner integration / no fabricated success | No |
| Assets / Attendance / Leave / DMS | Clearance items pending; honest owner language | No |
| Outbound notifications | Not browser-verified this run | External |
| Requests module risk | Known exception in Full UAT | External owner |

---

## 12. Cleanup

```text
Prefix: EXIT-BROWSER-UAT-20260807
Remaining UAT exits: 0
Remaining UAT HRMS users: 0
Remaining UAT Factor users: 0
Remaining overrides: 0
```

Command: `php tests/exit_management/cleanup_exit_browser_uat_fixtures.php` → **PASS**

Genuine cases were not truncated.

---

## 13. Final regression

| Suite | Totals |
| --- | --- |
| Authenticated UI UAT | **39 PASS / 0 FAIL** |
| Full UAT | **46 PASS / 0 FAIL / 1 NOT_RUN / 1 KNOWN_EXCEPTION** |
| Feature audit | **26 PASS / 0 FAIL / 1 NOT_RUN** |

---

## 14. URLs used

| Purpose | URL |
| --- | --- |
| Sign-in | `http://localhost/index.php/signin` |
| Sign-out | `http://localhost/index.php/signin/sign_out` |
| HRMS | `http://localhost/index.php/hrms/admin?user_id={factor_id}&appuser=…&hrms_brand_id=1` |
| Exit hashes | `#exit-my-exit`, `#exit-case-queues`, `#exit-case-overview`, `#exit-case-decision`, `#exit-settlement-documents` |

---

## 15. What must still be browser-clicked before PASS

1. Clearance Owner assigned-task path + waiver  
2. Employee ↔ HR interview privacy DOM/network round-trip  
3. Document draft/release/ack/restricted  
4. Withdrawal approve + decline  
5. Hold + manager resume deny + HR resume  
6. Management-initiated type label sweep (termination, death, absconding, …)  
7. Insights / Audit / Settings permission denies  
8. Completion blocker list UX  
9. Full light-mode pass on key pages  
10. HR Admin settings session  

Until those are **UI PASS**, Exit core must **not** be frozen as fully browser-accepted.
