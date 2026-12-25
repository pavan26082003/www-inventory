# Recruitment Offer Test Record Cleanup Report

## Safety controls

- All automated fixtures used unique `RECRUIT-OFFER-E2E-...` keys and `.invalid` addresses.
- Automated cleanup ran from `finally` in referential reverse order.
- Manual cleanup required exact candidate ID, brand, run key, email, application IDs, offer ID, handoff ID, and onboarding ID before beginning a transaction.
- The generated document was removed only after its resolved path was proven to be under `writable/hrms/recruitment/offers/1/43/`.
- Timeline cleanup was constrained to `entity_type='application'` and fixture applications 75/76; unrelated real entity 43 timeline rows were preserved.

## Final automated run

Run key: `RECRUIT-OFFER-E2E-20260801-041659-a43eeaa0`.

| Residual | Count |
|---|---:|
| Candidate | 0 |
| Templates | 0 |
| Applications | 0 |
| Offers / versions | 0 |
| Communication outbox / attempts | 0 |
| Generated files | 0 |

## Authenticated manual lifecycle fixture

Run key: `RECRUIT-OFFER-E2E-20260731-181240`.

Removed only the verified fixture candidate 53, applications 75/76, decisions 31/32, offer 43, its immutable version/file, handoff 14, onboarding 25 and onboarding-owned dependencies, offer/application timeline rows, and offer-owned outbox rows/attempts. Final residual counts for candidate, applications, decisions, offers, versions, handoff, onboarding, outbox, attempts, timeline, and file were all **0**.

## Browser persona

The temporary browser persona was removed by its recorded recovery state:

| Store | Fixture | Residual |
|---|---:|---:|
| Factor | 9192 | 0 |
| ERP | 9192 | 0 |
| HRMS | 402 | 0 |

The recovery-state JSON was removed after all three counts reached zero.

## Focused HR-response browser fixture

Run key: `RESPONSE-UI-20260801-050738-fbab653c`.

The signed-in browser flow created only a disposable `.invalid` candidate, selected application, approved template, sent offer, immutable PDF/version, response/audit rows, handoff, and onboarding record. Cleanup removed these in referential reverse order and removed the generated file only after checking containment under `writable/hrms/recruitment/offers/`.

Exact residual counts for candidate, application, offer, handoff, onboarding, and offer-owned outbox were all **0**. Browser persona HRMS 403 and its Factor/ERP identities were also removed with zero residuals. Both browser recovery-state JSON files were absent after cleanup.

## Baseline comparison

Post-cleanup `information_schema.TABLES.TABLE_ROWS` estimates for the twelve participating tables match the pre-run snapshot exactly: templates 0, onboarding 7, applications 16, candidates 16, communication attempts 0, outbox 15, jobs 14, offer versions 0, offers 8, decisions 0, timeline 44, HRMS users 29.

These are MySQL table estimates used only as a before/after invariant; the fixture-specific residual queries used exact `COUNT(*)` and returned zero. The additive product schema and governed metadata backfill intentionally remain and are not test residue.

## Data not changed by cleanup

No real candidate, employee, offer, response, document, audit history, communication history, or onboarding case was deleted. Five legacy incomplete generated snapshots remain for owner review.
