# Recruitment Automatic Communications Test Report

## Environment

- Date: 2026-07-31, Asia/Calcutta
- Project: `C:\Program Files\Ampps\www`
- Framework/database/UI: CodeIgniter 4, MySQL, Vanilla JavaScript, Lucide
- Installed CLI runtime: PHP 8.2.31
- Required compatibility: PHP 7.4.33
- Exact PHP 7.4.33 runtime: **NOT RUN** — no 7.4.33 executable is installed
- Delivery recipients: uniquely prefixed `.invalid` or `example.test` fixtures only; no real email was intentionally sent

## Automated results

| Suite/check | Result | Evidence |
|---|---:|---|
| Automatic communication focused harness | 20 PASS / 0 FAIL | `RECRUIT-E2E-COMM-20260731063606-ff5821` |
| Full Recruitment → Employee disposable E2E | 31 PASS / 0 FAIL / 1 N/A | `RECRUIT-E2E-20260731-063618-B0CF` |
| Full E2E cleanup | PASS | Guaranteed finally cleanup and participating-store search |
| Changed PHP lint | 21/21 PASS | PHP 8.2.31 `php -l` |
| PHP 8-only syntax scan | 0 hits | Nullsafe, attributes, enum, readonly, match expression, mixed/never return syntax |
| Embedded Recruitment JavaScript parse | 6/6 PASS | Candidate Pipeline, Interviews, Decisions/Offers, Onboarding, public offer response, Setup |
| Communication routes | 6 registered | Three admin and three API v1 history/retry/custom routes |
| Outbox worker smoke | PASS | 0 due; no exception |
| Outbox migration verification | PASS | 2/2 tables, 16/16 columns, 20/20 events for brands 1 and 2 |
| Backup-table cleanup verification | PASS | 0 removed targets remain; 11/11 active workforce tables remain |

The full E2E N/A is `SEAT_EDGE_CASES`: current configuration is `legacy_headcount`. The suite correctly did not switch authority. It separately passed `LEGACY_HEADCOUNT_OWNERSHIP`, proving Recruitment created or changed no Position, Seat, Organization, or Workforce Plan row.

## Focused behavior coverage

Passed coverage includes application received; internal stage with no candidate recipient; shortlist; interview schedule and both reminders; reschedule and obsolete-reminder cancellation; cancellation; idempotent duplicate prevention; panel/recruiter mailbox overlap; invalid email suppression; missing template skip; disabled event; custom message; resend linkage; cross-brand history isolation; view-only retry denial; canonical manage permission; legacy Talent read-only behavior; legacy onboarding view conversion denial; and zero outbox residue.

The full workflow additionally covers hiring request to job, multiple applications per candidate, scorecards, final selection, immutable offer PDF/versioning, material edit reapproval, secure offer response, expiry/reuse denial, onboarding idempotency, identity verification, required documents, acknowledgement integrity and single-use link evidence, readiness approval, Employee Master handoff, duplicate conversion prevention, demand closure, cross-brand service guards, and cleanup.

SMTP/provider failure was intentionally produced through safe invalid recipients. The business actions remained committed, the outbox/attempt rows retained the failure/retry state during the test, and exact fixture rows were removed by the harness.

## Authenticated browser acceptance

Browser acceptance used a disposable non-admin Recruitment persona with explicit permissions and no wildcard. It was tested at desktop 1440×900, tablet 1024×768, and mobile 390×844 in light and dark themes.

| Area | Result |
|---|---|
| Candidate Pipeline | PASS — responsive KPI/filter/list layout, internal list scrolling, no full-page horizontal overflow |
| Review drawer | PASS — Candidate Profile, Hold, Reject, Move Stage, Communication History visible and keyboard-addressable |
| Communication History | PASS after admin-route fix — chronology empty state, Custom Message modal, no routine Communicate requirement |
| Hiring & Jobs | PASS after permission-alias fix — visible and loads without 403 |
| Selection & Offers | PASS — interview list loads, no 500, mobile/tablet no page overflow |
| Onboarding | PASS after permission-alias fix — visible and loads without 403 |
| Recruitment Setup | PASS — exact 20-event library; 18 active and two intentionally inactive defaults; delivery editor scrolls within mobile modal |
| Theme controls | PASS — Settings and global toggle both switch light/dark; Recruitment pages retain tokenized contrast |
| Lucide | PASS — icons rendered; 44 icon nodes observed on tablet Pipeline |
| Console/network after fixes | PASS — fresh Selection & Offers load produced no warning/error; communication history returned successfully |

The earlier browser reproduction captured two defects that were then fixed and retested: a 404 for admin communication-history routes, and missing Hiring & Jobs/Onboarding navigation for a legitimate legacy Talent-permission persona.

## Cleanup verification

- Focused outbox harness residual rows: 0.
- Latest exact run-key audit across participating databases: 0.
- Disposable browser persona: 0 HRMS, 0 ERP, 0 Factor; state file removed; browser tab closed.
- Latest broad residue audit: 63 demo-indicator rows and 85 unproven historical timeline orphans retained for manual review. These are not proven disposable and were not altered.

## Limitations and external observations

- Exact PHP 7.4.33 execution is unavailable. Source remains typed and syntax-scanned for 7.4 compatibility.
- Real SMTP success was not exercised; this local audit intentionally used non-deliverable recipients. Provider success should be smoke-tested in a controlled staging environment.
- Recruitment remains configured for `legacy_headcount`. Treating Employee Master Seats as authority requires an approved separate cutover; this task did not change that integration contract.
- Movements is owned by Employee Master, so a Recruitment-only persona does not receive it through Recruitment permission aliases.
