# Recruitment Offer-to-Onboarding Test Report

**Test date:** 26 July 2026  
**Execution mode:** read-only product database checks plus pure/static tests  
**Result:** implementation tests pass; full governed end-to-end acceptance is pending reviewed schema approval

## Environment

| Item | Observed |
|---|---|
| OS/shell | Windows / PowerShell |
| Workspace | `C:\Program Files\Ampps\www` |
| CLI PHP | 8.2.31 |
| Target PHP | 7.4.33 |
| Exact PHP 7.4.33 binary | Not found |
| MySQL | 8.0.46 |
| Database | `hrms_db` |
| Framework | CodeIgniter 4 project layout |
| Browser session | In-app browser available, not authenticated |
| Git | Not available at workspace root |

All changed PHP was written to PHP 7.4-compatible syntax. Exact 7.4.33 execution is **NOT RUN**, not simulated.

## Automated results

### Focused read-only harness

Command:

```text
php tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php
```

Result: **12 PASS, 0 FAIL, 3 NOT RUN, 1 KNOWN_EXCEPTION**.

| Case | Result | Evidence |
|---|---|---|
| Template sanitizer, including remote-image guard | PASS | Unsafe tags, event attributes, URLs, CSS, and remote image source removed |
| Merge escaping | PASS | Candidate-controlled markup rendered as text |
| Unknown merge field | PASS | Unsupported variable rejected |
| View-only write denial | PASS | `talent.view` cannot manage/verify/convert onboarding |
| Explicit conversion permission | PASS | Generic onboarding manage does not grant conversion |
| Route declarations | PASS | Admin preview/download, public response, readiness routes present |
| Public response headers | PASS | no-store, CSP, frame, and referrer controls declared |
| No native prompt workflow | PASS | Governed dialogs/forms used for operational transitions |
| Brand-scoped read sources | PASS | Onboarding/checklist reads contain current-brand ownership joins |
| Offer Template governance | PASS | Preview, duplicate, merge fields, brand update check, status preservation present |
| Governed schema | NOT RUN | Review-only migration not applied |
| Live lineage invariants | PASS | 0 duplicate onboarding-by-offer; 0 offer lineage mismatch |
| Live legacy exceptions | KNOWN_EXCEPTION | 5 accepted offers without handoffs; 2 candidate-joining cases without accepted offers |
| Governed fixture E2E | NOT RUN | Requires approved governed schema and disposable write mode |
| Reviewed SQL set | PASS | Four scripts present; rollback deliberately guarded |
| Exact PHP 7.4.33 | NOT RUN | CLI is PHP 8.2.31 |

Machine-readable evidence: `writable/recruitment-offer-onboarding-audit/latest.json`.

### Syntax and compatibility

| Check | Result |
|---|---|
| PHP lint on 25 changed PHP/view/test files | PASS, 0 failures |
| Inline JavaScript compilation on 4 active views | PASS, 0 failures |
| Known PHP 8-only syntax/function scan | PASS, no matches |
| Static active-route declarations | PASS |
| `php spark routes` | NOT RUN: no `spark` file exists at workspace root |

Repeatable JavaScript command:

```text
node tests/recruitment/offer_onboarding/check_inline_js.js
```

## Offer document evidence

A disposable candidate-specific PDF fixture was generated through `OfferDocumentService`, inspected, rendered, and cleaned.

- Generator: TCPDF 6.2.17
- Pages: 1
- Page size: A4
- JavaScript: none detected
- Encryption: no (authorization is enforced by the application download route)
- Visual evidence: `docs/recruitment/evidence/pdf/immutable-offer-1.png`
- Fixture product record writes: none
- Temporary PDF: removed by `generate_offer_pdf_fixture.php --cleanup`

## Live read-only database checks

Observed final counts:

| Table | Rows |
|---|---:|
| `hrms_recruitment_offers` | 8 |
| `hrms_recruitment_handoffs` | 0 |
| `hrms_onboarding_records` | 7 |
| `hrms_onboarding_tasks` | 82 |
| `hrms_onboarding_document_checklist` | 16 |
| `hrms_onboarding_acknowledgements` | 2 |
| `hrms_onboarding_asset_handovers` | 0 |

The task executed SELECT-only audit queries. The harness has no product-data write mode, and the migration scripts were not executed. No fixture-owned product files or rows remain.

## Requested workflow coverage

| Test group | Result |
|---|---|
| Template sanitization, merge validation, value escaping, SSRF-resistant image handling | PASS |
| Permission intent and view-only write denial | PASS |
| Route presence and legacy alias preservation | PASS (static) |
| Brand-scoped onboarding/checklist reads and live offer lineage | PASS |
| Immutable PDF generation and visual render | PASS (disposable service fixture) |
| Create → approve → generate → send → accept → onboard → convert | NOT RUN: governed schema not applied |
| Same-brand/cross-brand write fixtures | NOT RUN: governed schema not applied |
| Duplicate active offer and concurrent seat claim fixtures | NOT RUN: governed schema not applied |
| Token valid/expired/reused/withdrawn/superseded mutations | NOT RUN: governed schema not applied |
| SMTP success/failure/retry using mail sandbox | NOT RUN: no approved safe recipient or mail sandbox configured |
| Document upload type/size/review/replacement fixture | NOT RUN: governed schema not applied; DMS callback risk is external |
| Identity active/mismatch/duplicate/cross-brand fixtures | NOT RUN: governed schema not applied and no disposable Factor identities supplied |
| Task/acknowledgement/handover readiness matrix | NOT RUN: governed schema not applied |
| Employee Master transaction success/failure/idempotency | NOT RUN: governed schema not applied |
| Existing Recruitment Phase 1 E2E | NOT RUN: it writes Hiring Request fixtures, an explicitly excluded workflow |

## Browser acceptance

The in-app browser was opened at `http://localhost/index.php/hrms/admin` and redirected to sign-in. No authenticated session was available. Consequently, the following are **NOT RUN**:

- authenticated Offer Desk and Onboarding workspace interaction;
- desktop 1440×900, tablet 1024×768, and mobile 390×844 screenshots;
- authenticated light/dark theme comparison;
- keyboard/focus behavior in the live shell;
- authenticated console and failed-network inspection.

No screenshots were fabricated. Source review confirms responsive breakpoints, light/dark token usage, native/custom dialog accessibility hooks, Escape/focus restoration logic, aria-live feedback, and controlled table/content overflow. These are not substitutes for authenticated visual acceptance.

## Cleanup and invariants

- Product schema changes: none.
- Product data changes: none.
- Disposable PDF output: cleaned after verification.
- Persistent evidence retained intentionally: one rendered PNG and read-only JSON result.
- Duplicate onboarding by offer: 0.
- Cross-brand offer/application/candidate/job lineage mismatches: 0.
- Test failures: 0.

## Acceptance conclusion

The scoped implementation and non-mutating tests pass. Final operational acceptance is **pending** approval/application of the reviewed SQL followed by the disposable governed E2E, mail-sandbox tests, Factor identity fixtures, Employee Master transaction tests, and authenticated responsive browser acceptance. The task is not represented as fully end-to-end passed.

