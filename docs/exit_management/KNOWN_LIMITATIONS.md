# Exit Management v2 Known Limitations

Updated after the 2026-08-07 enterprise completeness slice. Prefer `EXIT_MANAGEMENT_ENTERPRISE_COMPLETENESS_REPORT.md` for the current verdict and capability matrix.

## Runtime and acceptance

- Exact PHP 7.4.33 execution is `NOT RUN`; local CLI PHP is 8.2.31. Source lint and an explicit PHP 8-only construct scan passed.
- Authenticated in-app browser acceptance is `NOT RUN — sign-in required`. No signed-in tab or authorized test credential was available.
- The CodeIgniter CLI route listing does not enumerate this project's modular HRMS route file in the local configuration. HTTP dispatch and source registration were verified instead.
- Automated harness (latest): `24 PASS / 0 FAIL / 1 NOT_RUN` — see `writable/exit-management-audit/latest.json`.

## External owner integrations

- No approved Finance/Payroll Exit settlement adapter was found. The adapter records `integration_unavailable` and blocks completion; it never marks settlement paid.
- No approved Asset, Attendance/Leave, Recruitment replacement-demand, or outbound notification-delivery adapter was found. Owner signals remain unavailable/blocking where mandatory.
- Exit-owned document metadata lifecycle (draft/release/acknowledgement) and notification **queue** records are implemented. Official DMS binary upload/versioning and actual outbound email/in-app delivery still require approved adapters; deliveries stay `delivery_unavailable` without inventing success.
- Recruitment cancellation/replacement linkage records the coordination requirement only; Recruitment source was not modified.

## Workflow breadth (remaining)

- Direct administrative reversal is disabled with HTTP 409. A safe implementation needs approved Employee Master assignment restoration, seat occupancy rules, ERP HRMS entitlement compensation, and downstream integration reversals.
- Absconding supports restricted classification and the correct outcome, but a complete contact-attempt/show-cause evidence subworkflow is not yet implemented.
- Exit interview questionnaire (default template), HR/employee save APIs, privacy redaction, and case UI are implemented. Multi-template authoring library and deeper analytics from structured answers remain future work.
- Notification events are queued on state transitions and key document/interview actions. Configurable template dispatch and Day+N escalation scheduling are not included because no approved delivery adapter was found. Case-level overdue clearance/KT/LWD operational alerts are available.
- Detailed server-side notice pay/shortfall calculations are not connected to Payroll/Attendance owner contracts.
- The workbench implements core operational views and filters, but saved-view persistence, every requested organization/date/manager filter, reminder bulk action, reassignment, and due-date adjustment are not complete. No unsafe bulk-complete control was added.
- Department task evidence upload and dependency-editing UI remain limited without DMS ownership, although normalized task evidence/dependency tables exist.
- `hrms_exit_case_approvals` remains schema-available but unused for multi-approver configuration (single HR approve path is live).

## Security note (resolved)

- Resume from `on_hold` requires `exit.cases.approve`. It must not inherit `exit.manager.review` merely because the resume target is `manager_review` (fixed in the completeness slice; covered by harness `RESUME_PERMISSION_BOUNDARY`).

## Existing external defects and data risks

- The generic Requests module can still mutate legacy Exit state outside the new state authority. It is owned by another module and was not changed; routing such mutations through the Exit API is recommended (**EXTERNAL OWNER DEFECT**).
- Shared HRMS brand mapping has a potentially ambiguous direct ERP-ID fallback. ExitAccess does not use that fallback for cutoff; it resolves the authenticated employee through actual HRMS module grants and requires exactly one mapping. Shared authentication was not changed.
- SQL precheck reports one pre-existing cross-brand Exit-to-employee link. It was retained for authorized data-owner review.
- One active legacy/offboarding record may have been created by concurrent local development outside the final test prefix. The harness intentionally did not normalize or delete it.

## Compatibility behavior

- Dedicated case pages use the existing HRMS hash/partial shell convention rather than new server-rendered path segments. Each stage is a full workspace state; the selected case ID is kept in session storage.
- Legacy checklist rows remain for compatibility and are mirrored into normalized tasks. New orchestration uses normalized workstreams/tasks as the controlled source.
- Legacy status aliases continue to canonicalize through `ExitStatusCompatibility` / the normalize script.
