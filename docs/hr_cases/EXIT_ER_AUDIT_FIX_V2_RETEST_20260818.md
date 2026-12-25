# Exit Management + Employee Relations — Audit Fix v2 Retest

**Date:** 2026-08-18  
**Project:** `C:\Program Files\Ampps\www`  
**Mode:** QA / browser / regression only — **no product source or schema changes by this retest**  
**Baseline:** Latest developer package already applied  
**Controlled real case:** `EXIT-2026-000650` (read-only)

| Safety check | Result |
|---|---|
| Product source modified by QA | **NO** |
| Existing real records modified | **NO** |
| `EXIT-2026-000650` mutated | **NO** (unchanged: `status=completed`, `version_no=9`, `completed_at=2026-08-13 00:13:02`, `user_id=1627`) |
| Synthetic fixtures created | **YES** (prefix `ERV2-20260818-*`) |
| Synthetic fixtures remaining | **NO** (cleanup verified: 0 residual users / exits / HR Cases / test trigger) |

**Runtime observed:** AMPPS CLI + Apache PHP **8.2.31**. PHP **7.4.33 binary is not installed** on this host. Product files still claim PHP 7.4 compatibility while using PHP 8 typed properties (`HRMSBaseModel`, `HRMS_Database`, `ERP_Database`).

---

## 1. Executive verdict

Audit-fix v2 is **verified on the restored package** for the defects called out on 2026-08-13:

* Exit Cases register is no longer trapped behind “Select an Exit case”.
* Browser Back and in-UI Back clear `sessionStorage.hrms_exit_case_id` and restore the register.
* Finding / decision / action codes are controlled vocabulary with legacy alias normalization; invalid `action_code` is rejected.
* ER → Exit referral creates a **new subject Exit**, leaves the reporter Exit untouched, forces a high-level reason, and does not copy allegation/evidence/finding text.
* Cancelled Exit-origin ER can be replaced (`A != B`); a second create while A is active is idempotent.
* Retention considering / declined / accepted leave Exit active; accepted does **not** auto-withdraw; employee withdrawal + HR approve yields `withdrawn` with Employee Master still active.
* Completed Exit (`EXIT-2026-000650`) cannot be re-completed, marked Closure Ready, or withdrawn.
* `ready_to_exit` cannot Complete Exit; only `closure_ready` can.
* Complete Exit failure **after ERP HRMS cutoff and before HRMS commit** compensates access; retry completes employment/assignment/HRMS cutoff **once**; inventory grant unchanged; projection failure does not undo completion.

**Residual:** PHP 7.4.33 exact runtime is **not available** on this AMPPS host. Dedicated multi-login permission personas were **not** browser-run this session (service-layer `scopeMode` + API `mode=none` short-circuit were verified). Refer to Exit **button** still appears for any finalized decision; the **server** still rejects non-separation referrals.

**Overall:** Conditionally accepted for Exit + Employee Relations audit-fix v2 on the current package, with environment and persona-matrix caveats below.

---

## 2. Method

| Layer | What ran |
|---|---|
| Browser | Factor login as Balaji Kumar → HRMS brand 1 → Exit Cases + Employee Relations Cases; 1366×768 and 1440×900; light and dark |
| Service / DB | Disposable harness outside the product tree (`%TEMP%\exit_er_audit_fix_v2_retest_20260818.php`). Prefix `ERV2-20260818-*`. Cleaned in the same run. |
| Read-only | `EXIT-2026-000650` snapshot before and after (hash match) |

No PHP/JS/SQL/product document other than this report was modified.

---

## 3. Area scorecard

| Area | Result | Evidence |
|---|---|---|
| Exit Cases register | **PASS** | `#exit-case-queues` loaded “Exit Cases / One governed register…”, 8 cases, not “Select an Exit case”, `sessionStorage.hrms_exit_case_id=null` |
| Browser Back | **PASS** | Opened `EXIT-2026-000002` (`caseId=2`, hash `#exit-case-overview`, `sessionStorage=2`) → `history.back()` → `#exit-case-queues`, storage null, workspace closed, register visible |
| In-UI Back | **PASS** | Opened `EXIT-2026-000003` (`sessionStorage=3`) → `[data-close-case-workspace]` → queues, storage null, case 3 did not auto-reopen |
| Controlled vocab | **PASS** | UI selectors in `hr_cases/dashboard.php`; aliases `warning→written_warning`, `pip→pip_referral`, `management_separation→separation`, `terminate` / `terminate_employment→termination`; valid codes accepted |
| Invalid code rejection | **PASS** | `action_code=random_invalid_code` → `InvalidArgumentException`: “Unsupported corrective action. Choose one of the available controlled outcomes.” |
| ER → Exit confidentiality | **PASS** | New Exit `EXIT-2026-001084` for subject; reporter Exit `EXIT-2026-001076` untouched; reason forced to high-level server string; client `reason` ignored; 0 leaked allegation/evidence/finding events on the new Exit |
| Cancelled ER replacement | **PASS** | Active create idempotent (A=5426); cancel A; create B=5427; A remains `cancelled` |
| Retention Considering | **PASS** | Exit stayed `submitted`; retention action `in_progress`; employee `active` |
| Retention Declined | **PASS** | Decline recorded; action `completed`; Exit still active |
| Retention Accepted | **PASS** | Exit remained active; **not** auto-withdrawn; action `in_progress` |
| Accepted → Employee withdrawal | **PASS** | Employee → `withdrawal_pending` → HR approve → Exit `withdrawn`; EM `active` / `confirmed` / `exit_date=null`; retention action `completed`; HR Case remained `action_pending` (independently closable) |
| Completed Exit protection | **PASS** | 650: Complete is idempotent completed; Mark Closure Ready blocked; withdrawal approve blocked; workstreams not all `not_started` |
| Closure Ready enforcement | **PASS** | Synthetic `ready_to_exit` Complete Exit: “Exit can be completed only from closure ready.” Then Mark Ready for Closure → `closure_ready` |
| Complete Exit failure compensation | **PASS** | After cutoff, handoff forced to fail (`user_type=contractor`). EM still active; Exit still `closure_ready`; HRMS grant restored `active`; cutoff action `compensated` + restore action `completed` |
| Complete Exit retry | **PASS** | Restore `user_type=employee`, retry: Exit `completed`; EM `resigned` / `exited`; assignment ended once; HRMS `suspended`; inventory still `active` |
| Workstream synchronization | **PASS** | Assets/attendance/KT/docs/settlement updates moved streams off `not_started` immediately; finance `completed` after `no_payment_due`; completed 650 not all `not_started` |
| Permission scope | **PASS** (service) / **NOT_RUN** (live personas) | `exit.documents.view` / `audit.view` / `insights.view` → `scopeMode=none`; `exits()` API returns `[]` when mode is `none`; Cases nav does not include those feature keys |
| Privacy/confidentiality | **PASS** | Self/manager/subject workspace: no allegation, no findings. Exit API strips `employee_relations` for self and manager. Highly confidential ER case used for the referral fixture |
| Light/dark UI | **PASS** | 1366×768 and 1440×900; light and dark; no body horizontal scroll; no stuck loader; no duplicate error surface; Exit SPA has no `alert`/`confirm`/`prompt` |
| Synthetic cleanup | **PASS** | 0 residual prefix users/exits/cases; test trigger dropped; 650 hash unchanged |
| PHP 7.4.33 exact runtime | **FAIL** | Host is PHP 8.2.31; 7.4.33 not installed |

---

## 4. Section notes

### 4.1 Exit Cases navigation

SPA guard `isDedicatedCaseStageRoute()` excludes `#exit-case-queues` from the dedicated-stage empty state. `closeCaseWorkspace()` / hashchange to queues call `clearCaseWorkspaceState()` which removes `hrms_exit_case_id`.

Live: 8 permitted cases listed (including completed `EXIT-2026-000650`). Opening a case uses `history.pushState` to `#exit-case-overview`. Browser Back and in-UI Back both restored the register.

### 4.2 Controlled vocabulary

Finding / decision / action forms use `<select>` via `vocabularyOptions()`, not free-text. `HrCaseVocabularyService` is the server authority (`normalizeFindingCode` / `normalizeDecisionCode` / `normalizeActionCode`). `retention_review` remains an internal action code, not in the generic selector.

### 4.3 ER → Exit

`HrCaseReferralService::referToExit()` ignores client `reason` and persists:

`Employer-initiated separation following a finalized Employee Relations decision.`

Premature referral (before governed separation) is blocked. After finalized `termination` decision + termination action, a **new** Exit is created for `primary_subject_user_id`. The original reporter resignation Exit is unchanged.

**UI nuance (P3):** Refer to Exit is shown whenever `can_exit_referral` and a finalized decision exist in `action_pending`/`resolved`. It is **not** hidden until `hasApprovedSeparationAction()`. The API still enforces the separation gate.

### 4.4 Exit → ER cancel / reopen

`createFromExit()` reuses any non-cancelled linked case (GET_LOCK + idempotent lookup). After cancel, a replacement case is allowed and records `replaces_cancelled_case_id`.

### 4.5 Retention

Accepted retention does not mutate Exit. Withdrawal is the Exit-owned path. `ExitWithdrawalService::completeLinkedRetentionAfterWithdrawal()` marks the retention action completed without closing the HR Case.

HRMS brand grant was not provisioned on the retention employees (no ERP identity on those fixtures). Employee Master remaining active is the authoritative employment check for that path.

### 4.6 Complete Exit saga (priority test)

Pre-failure capture (synthetic closure-ready case): employee `active` / `confirmed`; primary assignment active; ERP HRMS grant `active`; inventory grant `active`.

Failure inject (data-only, no product edit): set `hrms_users.user_type='contractor'` after cutoff so `ExitEmployeeHandoffService::completeExit` cannot find an employee row. Result:

* Cutoff had applied, then compensation restored HRMS access.
* Access actions: `suspend_hrms_module_access` = `compensated`, `restore_hrms_module_access` = `completed`.
* Exit remained `closure_ready`.
* Employee Master not exited.

Retry after restoring `user_type='employee'`, with a session-scoped UPDATE trigger on `hrms_exit_workstreams` for that exit id only (dropped in cleanup):

* Complete succeeded; Exit `completed`.
* Employee `resigned` + `employment_stage=exited` once.
* Assignment `ended` once.
* HRMS grant `suspended` once.
* Inventory grant still `active`.
* Completion was **not** rolled back by projection failure.

Workspace remained readable. The projection warning chip did not always appear because `refreshProjection()` skips UPDATE when stream rows already match, so the trigger may not fire on a later workspace open.

### 4.7 Permissions

| Key | `scopeMode` | Cases nav | Brand-wide list API |
|---|---|---|---|
| `exit.documents.view` | `none` | No (`canNavExitSettlement` only) | `[]` when mode `none` |
| `exit.audit.view` | `none` | Administration only | `[]` |
| `exit.insights.view` | `none` | Overview only | `[]` |
| `exit.cases.view` / `exit.manage` | `full` | Cases | full scoped list |
| none | `none` | hidden | `[]` |

Live browser matrix for employee / manager / clearance / HR Ops / HR Admin / NoAccess / cross-brand accounts was **not** repeated with dedicated login fixtures in this run.

`ExitManagementModel::getExitRecords()` still treats unknown `_scope_mode` as full. That is safe only because `ExitManagementApiController::exits()` returns `[]` when `scopeMode === 'none'`. Do not call the model without the API short-circuit.

### 4.8 UI

No body horizontal overflow at 1366×768 or 1440×900 in light or dark. Theme class `dark ems-theme-dark` applied correctly. No stuck Exit loader after register load. Exit dashboard source contains no `alert(` / `confirm(` / `prompt(`.

P3 only: accessibility tree concatenates some option groups (Exit create confidentiality “StandardRestrictedHighly restricted”; ER create type “Select typeGrievanceWorkplace Conflict…”). Visible labels in the live Exit register were humanized. Combobox option **values** remain snake_case in the accessibility snapshot; on-screen option text uses labels.

---

## 5. Defect register

### Open P0

None.

### Open P1

None. Prior **EXIT-ER-AUDIT-001** (Complete Exit saga without compensation) **did not reproduce** on v2. Compensation + retry behaved as specified.

### Open P2

None user-facing in this retest.

Observation (not scored as a product bug in the live API): `getExitRecords()` does not treat `none` as an empty list; the controller does. Recommended minimal fix if the model is reused: return `[]` when `_scope_mode === 'none'`. **Do not implement in this QA pass.**

### P3 report-only

1. **Refer to Exit CTA gating** — `app/Views/Hrms/pages/hr_cases/dashboard.php` `renderDrawerActions()` shows Refer to Exit for any finalized decision. Server `referToExit()` still requires a separation-class decision/action. Recommended: hide the button unless workspace readiness says exit referral is allowed. Do not implement here.
2. **Concatenated control labels in a11y tree** — Exit create confidentiality and ER create type strings. Visual layout was acceptable; no redesign requested.
3. **KT workstream can stay `in_progress` immediately after waive** until mandatory stream tasks are completed. Authoritative KT domain is waived; projection then catches up when tasks are closed. Expected by `combineDomainAndTasks()`.

---

## 6. Recommended minimal fixes (not implemented)

| Item | Files | Minimal change |
|---|---|---|
| PHP 7.4.33 runtime | Host AMPPS, not application | Install/select PHP 7.4.33 if that remains the contract; or formally retarget 8.2. Current sources already use PHP 8 typed properties |
| Refer to Exit button | `app/Views/Hrms/pages/hr_cases/dashboard.php` | Gate on server-provided `can_refer_exit` / separation readiness, not merely `finalDecision` |
| Model list none-scope | `ExitManagementModel::getExitRecords` | If `_scope_mode==='none'`, return empty array |

---

## 7. Cleanup

Prefix `ERV2-20260818-*` employees, Exit cases, HR Cases, links, findings, decisions, actions, events, ERP test users (`*@example.test`), ERP HRMS/inventory grants, and trigger `trg_erv2_retest_20260818` were deleted in the same harness run.

Residual counts: users=0, exits=0, cases=0, trigger=0.  
`EXIT-2026-000650` pre/post snapshot hash matched.

---

## 8. Counts

| Layer | PASS | FAIL | NOT_RUN |
|---|---:|---:|---:|
| Browser interactive | 10 | 0 | 4 |
| Automated / service harness | 84 | 1 | 0 |

Browser NOT_RUN: dedicated employee/manager/clearance/NoAccess/cross-brand logins; live finding-form submit (0 ER cases in UI at check time; selectors present in SPA); live Refer to Exit click (service-layer referral used instead).

Automated FAIL: `PHP_7433_EXACT_RUNTIME` only.

---

## 9. Files inspected (read-only)

* `app/Views/Hrms/pages/exit/dashboard.php`
* `app/Views/Hrms/pages/hr_cases/dashboard.php`
* `app/Views/Hrms/index.php`
* `app/Models/HRMS/Exit/ExitManagementModel.php` (`completeExitRecord`, `markExitClosureReady`)
* `app/Services/HRMS/Exit/ExitAccessService.php`
* `app/Services/HRMS/Exit/ExitPermissionService.php`
* `app/Services/HRMS/Exit/ExitOffboardingService.php`
* `app/Services/HRMS/Exit/ExitWithdrawalService.php`
* `app/Services/HRMS/HrCases/HrCaseVocabularyService.php`
* `app/Services/HRMS/HrCases/HrCaseReferralService.php`
* `app/Services/HRMS/HrCases/HrCaseDecisionService.php`
* `API/V1/HRMS/Exit/ExitManagementApiController.php`
* `API/V1/HRMS/HrCases/HrCasesApiController.php`
