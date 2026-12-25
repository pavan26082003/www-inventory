# Exit Management Current-State Audit

Audit date: 2026-08-01  
Repository: `C:\Program Files\Ampps\www`  
Runtime observed: PHP 8.2.31 CLI, CodeIgniter 4 application, MySQL (`hrms_db` and `erp_db`)  
Target compatibility: PHP 7.4.33  
Audit rule: read-only inspection completed before this document and the decisions log were created.

## Executive finding

The active Exit implementation is a prototype, not an enterprise offboarding system. It has a useful brand-scoped case register, a review/notice sub-workspace, configurable checklist rows, a dedicated Exit event table, and an Employee Master handoff boundary. It does not yet implement the required role pages, controlled state machine, withdrawal/reversal, structured knowledge transfer, settlement/integration ownership, documents, access-action evidence, or separation-outcome mapping.

The most serious confirmed defect is in `ExitEmployeeHandoffService`: every completed case writes `hrms_users.status = resigned`, irrespective of case type. The existing global ERP identity is separate from HRMS access, so this behavior is unnecessary and inaccurate.

## Active architecture

### Active routes

- Page: `GET hrms/admin/page/exit-dashboard` -> `HRMSController::page/exit-dashboard`.
- Legacy page redirect: `hrms/admin/page/talent-exit-management` -> `hrms/admin/page/exit-dashboard`.
- API: list, case detail, lookups, create, review save, notice save, approve, reject, start clearance, task update, checklist settings, settlement pending, and complete under `hrms/admin/exit/*`.

### Active files

- `app/Views/Hrms/pages/exit/dashboard.php` — active 2,168-line single-page prototype.
- `API/V1/HRMS/Exit/ExitBaseApiController.php` — login/permission guard and response wrapper.
- `API/V1/HRMS/Exit/ExitManagementApiController.php` — all active Exit endpoints.
- `app/Models/HRMS/Exit/ExitManagementModel.php` — case/checklist workflow and completion.
- `app/Models/HRMS/Exit/ExitCaseWorkspaceModel.php` — review versions, notice plan, readiness and timeline.
- `app/Models/HRMS/HRMSExitChecklistModel.php` — checklist template configuration.
- `app/Services/HRMS/Exit/ExitPermissionResolver.php` — permission intent aliases.
- `app/Services/HRMS/Employees/ExitEmployeeHandoffService.php` — Employee Master cutover boundary.
- `app/Config/HRMS_Routes.php`, `app/Controllers/HRMS/HRMSController.php`, `app/Controllers/HRMS/HRMSBaseController.php`, `app/Views/Hrms/index.php`, and `HRMS_Assets/js/hrms.js` — shell integration.

### Inactive legacy files

- `Views/Hrms/pages/talent/exit-management.php` is not in the active `app/Views` tree and is retained only as historical UI evidence.
- `hrms_talent_activity_timeline` remains a compatibility history source. New Exit events prefer `hrms_exit_case_events`.
- `HRMSRequestModel` can still create and directly mutate an Exit record for the generic `exit_request` type. That is a legacy integration bypass outside this Exit-owned remediation slice.

## Current database

Live audit counts before migration:

- `hrms_exit_records`: 6 rows (5 brand 1, 1 brand 2).
- Statuses: 3 completed, 1 under_review, 1 clearance_pending, 1 final_settlement_pending.
- `hrms_exit_checklist_items`: 17 rows.
- `hrms_exit_checklist_requirements`: 8 rows.
- `hrms_exit_case_reviews`, `hrms_exit_notice_details`, and `hrms_exit_case_events`: 0 rows each.

Current core tables:

- `hrms_exit_records`
- `hrms_exit_checklist_items`
- `hrms_exit_checklist_requirements`
- `hrms_exit_case_reviews`
- `hrms_exit_notice_details`
- `hrms_exit_case_events`

Schema limitations:

- `hrms_exit_records.status` is a narrow ENUM and omits returned, on-hold, withdrawal, disputed, reversed and failed states.
- `hrms_exit_records.exit_type` omits death-in-service and administrative correction/reversal.
- Cases lack case number, owner, confidentiality, priority, source metadata, current blocker, next action, version and cutoff fields.
- Checklist items use a flat four-state ENUM and cannot represent dependencies, evidence, waiver approval, workstreams, ownership context, or safe escalation.
- Event rows lack before/after snapshots, reason, request metadata and source reference columns.
- No normalized knowledge-transfer, settlement-link, access-action, document, acknowledgement, replacement-link or notification-delivery tables exist.
- No database constraint prevents two concurrent active cases. The model performs only an application-level precheck without a locking transaction.

## What currently works

- Brand predicates are applied to active Exit case, review, notice, event and checklist reads/writes.
- A non-employee cannot be selected for a new case.
- An obvious duplicate active case is rejected by the model.
- Manager and HR review versions can be stored when migration tables exist.
- Notice days, waiver days and shortfall are calculated server-side.
- Approval is blocked until manager review, HR review and approved last-working date are present.
- Department-task users receive a reduced record shape and can update only assigned task rows.
- Clearance must be complete/waived before the prototype settlement transition.
- Employee Master assignment rows are ended rather than deleted.
- Global Factor/ERP identity rows and mappings are not deleted by the current Exit code.
- The active UI is scoped, token-based, responsive, light/dark compatible, and uses Lucide.

## Confirmed defects and security risks

1. **Incorrect status mapping:** every completion writes `resigned`, including termination, retirement, contract completion, internship completion, absconding and mutual separation.
2. **Wrong access ownership in checklist:** a locked task named “eFactor / ERP access deactivation” implies global identity deactivation. Exit must instead apply brand-scoped HRMS module access only.
3. **No access-action service/evidence:** completion does not record or verify `erp_user_module_access` changes.
4. **No single transition authority:** controllers call several model methods that each update status directly.
5. **Review-role spoofing risk:** the review endpoint selects permission from the submitted `review_type`; it does not prove self ownership or reporting-manager scope.
6. **Full-case scope risk:** all users with any broad Exit view alias can receive all cases; dedicated self and reporting-manager scoping do not exist.
7. **Department task mutation is incomplete:** task status permits direct `waived` without a separate waiver request/approval or self-approval guard.
8. **Completion gates are incomplete:** current completion checks only checklist state and prototype settlement state. It does not verify effective date, settlement owner status, access cutoff, documents, acknowledgements, KT, assignment readiness, or final approval.
9. **Fake settlement authority:** “Move to final settlement” changes Exit status without an approved Finance/Payroll request, calculation or payment contract.
10. **Flat checklist model:** warnings/PIP/discipline, handover, assets, access, Finance and closure are not separated into workstreams.
11. **No confidential case controls:** involuntary cases use the same record response and screen as voluntary cases.
12. **No withdrawal/reversal:** history-preserving withdrawal, cancellation and correction flows are absent.
13. **Single-page processing:** the complete workflow is processed inside one loaded page; full-page role workspaces and stage routes are absent.
14. **Legacy direct mutation:** generic Requests code creates and updates Exit rows outside the Exit state authority. Reported externally; not changed in this slice.

## Identity and entitlement evidence

- Global identity: `erp_db.erp_users` and the legacy Factor identity remain separate.
- Brand membership: `erp_db.erp_user_brand_access`.
- Module entitlement: `erp_db.erp_user_module_access`, with `module_key = 'hrms'` and statuses `active`, `inactive`, `suspended`, `removed`.
- HRMS local employment/access row: `hrms_db.hrms_users`.
- `HRMSBaseController` requires both an active HRMS record and active ERP HRMS module access. Therefore a separation can deny HRMS while leaving the global identity, brand membership, Finance/Inventory/etc. module access, and shared central session untouched.
- Current live ERP data contains 35 active HRMS module grants across three ERP brands.

## Integration ownership findings

- Employee Master/Organization: authoritative assignment and seat data are available in `hrms_employee_position_assignments`, `hrms_positions` and `hrms_position_seats`.
- Finance/Payroll: no approved employee final-settlement Exit API was found. Exit must expose “integration unavailable/pending” and block required gates, not mark payment successful.
- Assets: no approved Exit asset-return adapter was found. Existing generic checklist rows are not Asset source-of-truth evidence.
- DMS: document storage and email components exist, but no approved Exit document contract was found.
- Attendance/Leave: no Exit closure adapter was found.
- Recruitment: `replacement_hiring_request_id` exists and Recruitment reads prior Exit history, but no approved vacancy-demand handoff contract was found.
- Notifications: no Exit-owned delivery log or safe-recipient enforcement exists.

## UI assessment

Retain:

- Tokenized styling, 5/6/8px radii, compact controls, responsive grids, Lucide refresh, focus-visible states, controlled table scrolling and loading/empty/error states.
- Operational table, quick preview drawer and small confirmation forms.

Move or replace:

- Replace the four-tab prototype with role pages: Overview, My Exit, Manager Queue, HR Case Inbox, Offboarding Workbench, Department Clearances, Settlement & Documents, Insights, Settings and Audit Log.
- Keep one sidebar entry and permission-aware internal navigation.
- Move full case work to a dedicated shell route and reserve drawers for preview.
- Replace checklist completion controls with workstream/task actions and real unavailable-integration states.

## Recommended migration path

1. Add an additive v2 schema and backfill legacy cases/tasks as review-required; do not delete history.
2. Introduce one state-machine service, scope service, audit service, access service and readiness service.
3. Preserve existing successful API envelopes while adding role-scoped page endpoints and transition actions.
4. Change completion to map the true outcome, end assignments, and suspend only the ERP HRMS module grant.
5. Add role pages and dedicated case-stage hash routes compatible with the existing HRMS shell.
6. Keep unavailable external workstreams visibly blocked until owning-module adapters are approved.
7. Report the generic Requests direct-write bypass for separate integration remediation.

