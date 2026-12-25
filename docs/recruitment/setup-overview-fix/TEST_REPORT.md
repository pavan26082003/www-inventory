# Recruitment Setup Overview Test Report

## Outcome

PASS for the repaired endpoint and all executable in-scope regression checks. The active endpoint returns HTTP 200 with real database data, the V5 page no longer enters complete fallback mode, cross-brand decoys are not exposed, permission denial returns 403, and all disposable fixtures were removed.

## Environment

- Project root: `C:\Program Files\Ampps\www`
- Web entry point: root `index.php`
- CodeIgniter: 4.1.1 (`system/CodeIgniter.php`)
- CLI/Apache PHP available: 8.2.31
- Required target compatibility: PHP 7.4.33
- Exact PHP 7.4.33 runtime: NOT RUN; no installed AMPPS PHP binary reported 7.4.33
- MySQL: 8.0.46
- Front end: Vanilla JavaScript, Lucide, existing Outfit/global token HRMS shell
- Browser host viewport during acceptance: 887x698; requested viewport overrides were not applied by the desktop host

## Pre-change evidence and schema

The Apache log captured the fatal before source modification. No CodeIgniter application log existed in `writable/logs` for the event; that absence is recorded in the backup notes. The schema-only export covers:

`hrms_recruitment_settings`, `hrms_recruitment_workflow_templates`, `hrms_recruitment_interview_kits`, `hrms_offer_letter_templates`, `hrms_onboarding_ack_templates`, `hrms_recruitment_communication_templates`, `hrms_recruitment_sources`, `hrms_recruitment_sla_rules`, `hrms_candidate_form_templates`, `hrms_candidate_form_template_fields`, `hrms_public_form_links`, `hrms_public_form_email_invites`, `hrms_public_form_submissions`, `hrms_departments`, and `hrms_users`.

All 15 tables exist. The fatal occurred before the first query, so there was no failing SQL statement to repair.

## Executable focused suite

Command:

```text
php tests\recruitment\setup_overview\run_setup_overview_validation.php
```

Result: **13 PASS, 0 FAIL**.

| Test | Result | Evidence |
|---|---|---|
| Active model class load | PASS | Child class loads after removal of the illegal visibility override. |
| View-only actions hidden | PASS | Active V5 view contains the Setup-scoped authoritative hidden rule. |
| Real database overview | PASS | Seven sources, five SLA rules, no warnings, required model keys present. |
| Empty brand state | PASS | Unknown brand produced governed defaults/empty collections without an exception. |
| JSON encoding | PASS | `json_encode` completed with `No error`. |
| Optional-section isolation | PASS | Disposable malformed-schema clone returned valid other sections and warnings for referral departments and recruitment sources. |
| Unauthenticated direct request | PASS with shared-contract note | HTTP 302 sign-in redirect from the pre-controller shared security layer; never HTTP 500. |
| Authenticated endpoint | PASS | Login 200, HRMS shell 200, overview 200, `success=true`. |
| Successful API contract | PASS | All V5 keys present; existing wrapper and field names preserved. |
| Populated real data | PASS | Real source/SLA records returned; zero application-form templates was accepted in that run. |
| Repeated request | PASS | Second authenticated request returned HTTP 200 and `success=true`. |
| Unauthorized brand hint | PASS | HTTP 200 authorized brand view; uniquely prefixed brand-2 decoy absent. |
| Unauthorized permission | PASS | Authenticated no-permission persona received JSON HTTP 403 and `success=false`. |

The missing-primary-schema scenario is represented by the pre-change class-load failure and by schema verification. Because all Setup data stores are intentionally section-isolated in the current design, malformed/missing section tables are warnings, not a single fabricated core-success payload. No live table was renamed or dropped to manufacture a destructive test.

## Browser acceptance

Authenticated testing used uniquely prefixed bcrypt-protected personas and the active route `http://localhost/index.php/hrms/admin#recruitment-setup`.

| UI check | Result | Evidence |
|---|---|---|
| Setup loads real data / no complete fallback | PASS | Careers was Enabled; KPI values were workflows 0, documents 8, communications 0, SLA 5. Sources and SLA records were visible. |
| Nine workspace selections | PASS | Careers, Application Forms, Workflow Templates, Interview Kits, Offer Templates, Onboarding Letters, Communications, Referral Policy, and Sources & SLA each selected and rendered its expected heading. |
| Real empty states | PASS | Live zero-record workflow, interview-kit, and communication collections rendered without page failure. |
| Refresh | PASS | Refresh completed, retained the selected workspace, and showed no loading/error fallback. |
| Loading/error/retry controls | INSPECTED | V5 handlers and visible-state elements exist; retry is bound to the same `load()` path. No live failure was introduced solely to force the page into error state. |
| Warning state | PASS at API/model; INSPECTED at UI | Clone produced section warnings; V5 maps `_warnings` into the existing warning status. Live schema had no warning to display. |
| View-only permission state | PASS after remediation | All manage permissions were false; write buttons had `hidden=true`, computed `display:none`, and zero width. Careers fields were disabled. |
| Manage permission state | PASS | Setup manage permission exposed the existing actions without shape/layout changes. |
| Native editor above shell | PASS | Offer Letter Template Studio opened as an active native `dialog`, covered the 698px host viewport, locked body scroll, loaded the shared editor, and closed via Cancel with focus/scroll state restored. |
| Light theme | PASS | Global theme changed to `light`; no body horizontal overflow. |
| Dark theme | PASS | Global theme changed back to `dark`; no body horizontal overflow. |
| Horizontal overflow | PASS at host viewport | Document and Setup main content had no horizontal overflow. |
| Console / failed Setup request | PASS within available diagnostics | No Setup-scoped console error was observed; the rendered real data and authenticated direct HTTP test confirm the overview request completed with 200. Earlier dashboard notification failures were outside Setup and were not modified. |
| Desktop 1440x900 | NOT RUN | Desktop host ignored the requested capability override and remained 887x698. |
| Tablet 1024x768 | NOT RUN | Same host limitation. |
| Mobile 390x844 | NOT RUN | Same host limitation. Source breakpoints and inline JavaScript syntax were verified, but this is not claimed as a rendered breakpoint test. |

## Technical checks

- `php -l` PASS: active model, active view, API harness, browser-fixture utility.
- `php spark routes` PASS: both admin and API alias routes resolve to `Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::overview`.
- Inline JavaScript syntax PASS: 18/18 scripts, including active `setup.php`.
- PHP 7.4 compatibility scan PASS by inspection: no `match`, nullsafe operator, union types, named arguments, attributes, enums, readonly declarations, constructor property promotion, or PHP 8 string helpers were introduced.
- Exact PHP 7.4.33 execution: NOT RUN; all AMPPS candidates were PHP 8.2.31.
- Apache log: no new `RecruitmentSetupModel::hasColumn` fatal was added after the final pre-fix occurrence at 12:40:21.
- Database schema changes: none.

## Cleanup and isolation

- Focused API harness personas: removed from Factor, ERP, and HRMS databases.
- Browser persona and both permission overrides: removed.
- Brand-2 source decoy: removed.
- Disposable malformed-schema database: dropped.
- Temporary cookie files: removed.
- Post-check: Factor fixture rows 0, ERP fixture rows 0, HRMS fixture rows 0, decoy rows 0, clone databases 0, browser fixture state file absent.
- Existing non-fixture Recruitment data was not normalized, deleted, or rolled back.

## Report-only limitations

1. Unauthenticated API requests are redirected with HTTP 302 by shared authentication before the Recruitment controller can return JSON 401. Shared authentication was outside scope.
2. Exact desktop/tablet/mobile viewport acceptance could not be executed because the installed in-app browser host ignored viewport overrides.
3. No live schema was intentionally broken to force a destructive required-schema test; the schema was instead verified read-only and missing optional sections were exercised in an isolated clone.
