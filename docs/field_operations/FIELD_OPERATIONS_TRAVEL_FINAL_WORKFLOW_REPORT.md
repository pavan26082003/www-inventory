# Field Operations — Travel Final Workflow Report

## Verdict

The three-domain travel model is now aligned end-to-end:

1. **Travel Budget / Advance** — pre-travel estimates (itemized) + supporting docs + manager approve/allocate  
2. **Actual Travel Expenses** — post-travel expense lines on monthly claims with receipts  
3. **Monthly Claim / Settlement** — mileage + actual expenses − advance received = settlement basis  

Estimate rows are never treated as actual spend. Finance payment/accounting remains outside Field Operations.

---

## Phase 0 — Audited old workflow

### What already existed (kept)

| Domain | Structure | Status |
|---|---|---|
| Travel Budget request | `hrms_field_travel_budget_requests` | Keep — requested / approved / allocated remain separate |
| Estimate lines | `hrms_field_travel_budget_request_items` | Keep — already present via schema bootstrap |
| Budget supporting docs | `hrms_field_travel_budget_request_documents` | Keep — private `WRITEPATH` storage |
| Monthly claim | `hrms_field_monthly_travel_claims` | Keep |
| Trip evidence lines | `hrms_field_monthly_travel_claim_lines` | Keep — planned / GPS / odometer / claimed / approved distance |
| Actual expenses | `hrms_field_monthly_travel_claim_expenses` | Keep — amount vs approved_amount |
| Employee My Travel & Claims | `field-operations-self.php` | Keep visual direction; workflow corrected |
| Manager Travel & Claims | `field-operations.php` travelbudget panel | Minimal adjustments only |
| Tracking proofs | Tracking proof API | Keep for actual expense receipts |

### What was wrong / incomplete

| Issue | Action |
|---|---|
| `getRequestById()` returned before attaching `budget_items` / documents | Fixed |
| `getPolicyById()` missing return | Fixed |
| Travel mode not persisted | Added `travel_mode` (additive) |
| Monthly settlement ignored advances in persisted claim totals | Added advance/settlement computation + columns |
| No authenticated budget-document download | Added secure download endpoint |
| Estimate vs actual UI could still feel mixed in overview math | Settlement now uses claim advance fields and allows negative advance balance |
| Previous reviewed SQL pack incomplete for final model | Updated pack; **not executed as migration** |

### Unexecuted SQL decision

Previous pack at `database/field_operations_travel_budget_request/` correctly created estimate-item and supporting-document tables.

It did **not** yet cover:

- `travel_mode`
- `advance_received_amount` / `net_settlement_amount`
- expense `vendor_name` / `invoice_number`

**Decision:** update the reviewed pack to the final additive model.  
**Execution status:** **NOT executed** as a controlled migration in this pass.  
Local schema bootstrap (`ensureSchema()`) may add the same objects when the app loads — that is the existing FO bootstrap path, separate from approving/running the SQL pack.

---

## Final workflow

```
Field Work Assigned
        ↓
Employee requests Travel Budget (estimate lines + docs + travel mode)
        ↓
Manager reviews estimate → Approve / Adjust / Reject
        ↓
Mark Allocated (advance received)
        ↓
Employee travels (My Field Work lifecycle unchanged)
        ↓
Monthly Claim submitted from GPS-backed trips
        ↓
Actual expenses + receipts attached to claim
        ↓
Settlement = mileage + actual expenses − advance
        ↓
Manager review (distance/expense adjustments require reason)
        ↓
Sent to Finance (status only — no payment posting)
```

---

## Schema used

### Travel Budget (estimate / advance)

- `hrms_field_travel_budget_requests`  
  - keeps `requested_amount`, `approved_amount`, `allocated_amount`  
  - additive: `travel_mode`
- `hrms_field_travel_budget_request_items` — estimate categories/amounts  
- `hrms_field_travel_budget_request_documents` — pre-travel supporting files  
- `hrms_field_travel_budget_events`

### Monthly Claim (actual / settlement)

- `hrms_field_monthly_travel_claims`  
  - additive: `advance_received_amount`, `net_settlement_amount`
- `hrms_field_monthly_travel_claim_lines` — trip distances (raw evidence preserved)
- `hrms_field_monthly_travel_claim_expenses`  
  - additive: `vendor_name`, `invoice_number`
- `hrms_field_monthly_travel_claim_events`

No duplicate monthly-claim tables were created.

---

## Migrations

Location: `database/field_operations_travel_budget_request/`

| File | Purpose |
|---|---|
| `01-precheck.sql` | Safety checks |
| `02-apply.sql` | Additive tables + columns |
| `03-verify.sql` | Post-apply verification |
| `04-rollback.sql` | Drops additive items/docs tables and new columns only |

**Migration execution status:** **NOT EXECUTED** (reviewed only).

---

## Travel Budget implementation

- Employee selects own eligible Field Work.
- Itemized estimate lines; **server recomputes total** via `normaliseBudgetItems()`.
- Travel modes: own/company vehicle, taxi, auto, bus, train, metro, flight, other.
- Supporting docs: JPEG/PNG/WEBP/PDF, MIME+extension check, private storage.
- Manager approve preserves requested amount; adjusted approved amount requires note.
- Allocate records advance received separately from estimates.

## Actual expenses implementation

- Added only against employee-owned monthly claims in reviewable status.
- Categories accepted as labels; eligibility remains policy/backend authority.
- Receipts use Tracking proof ownership (`session_id` on claim line).
- Optional vendor / invoice fields when schema columns exist.

## Supporting documents

- Budget docs: authenticated download  
  `GET .../travel-budget/documents/download?document_id=`
- Verifies ERP session, brand, owner **or** managing manager, path under `uploads/hrms/field_travel_budget/`.
- No filesystem path returned to browser.

## Monthly Claim settlement

Example QA math:

| Component | Amount |
|---|---|
| Mileage | ₹1,500 |
| Actual expenses | ₹7,350 |
| Eligible total | ₹8,850 |
| Advance received | −₹7,000 |
| **Settlement basis** | **₹1,850** |

If advance exceeds eligible total, net settlement is negative (advance balance shown). No Finance recovery logic is posted.

## Manager review

- Budget approve drawer can load estimate breakdown via scoped request detail.
- Monthly claim detail shows mileage, expenses, advance, settlement basis.
- Distance / expense amount changes still require reason; GPS evidence unchanged.
- `sent_to_finance` remains a handoff status only.

## Security

- Employee scoped to own assignments / requests / claims / docs.
- Manager scoped via existing Field Agent management checks.
- Browser employee_id/brand_id never used as authorization.
- Foreign proof IDs and foreign document IDs rejected.

## Changed files

- `app/Models/HRMS/HRMSFieldTravelBudgetModel.php`
- `API/V1/HRMS/HRMSFieldOperationsApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/field-operations-self.php`
- `app/Views/Hrms/pages/field-operations.php`
- `database/field_operations_travel_budget_request/*.sql`
- `tests/hrms/field_operations_travel_final_workflow_verify.php`
- `docs/field_operations/FIELD_OPERATIONS_TRAVEL_FINAL_WORKFLOW_REPORT.md`

## Tests

| Test | Result |
|---|---|
| `tests/hrms/field_operations_travel_final_workflow_verify.php` | **20/20 PASS** |
| `tests/hrms/field_operations_travel_budget_request_static_verify.php` | **9/9 PASS** |
| PHP lint (model + controller) | PASS |
| Settlement QA scenario (1500+7350−7000=1850) | PASS |
| Negative advance balance (−1000) | PASS |

Runtime browser/manager fixture E2E was not run in this pass (no disposable authenticated Employee A / Manager M session provided).

## Manual acceptance steps

1. Apply reviewed SQL pack on target DB after approval (`01`→`02`→`03`), **or** rely on `ensureSchema()` bootstrap.
2. As Employee A: open My Travel & Claims → Travel Budget → New Request with estimate lines + travel mode + document.
3. Confirm requested total is server-driven (tampered browser total ignored).
4. As Manager M: review estimate breakdown, approve ₹7,000 against higher request, mark allocated.
5. Complete Field Work travel/proof lifecycle (unchanged My Field Work).
6. Submit Monthly Claim for the month; add actual expenses with receipts.
7. Confirm Overview shows mileage + actuals − advance settlement (not estimate rows).
8. Confirm estimate Hotel ₹4,000 is still stored on budget request and actual Hotel ₹3,600 is a separate expense.
9. Manager adjusts a distance/expense with reason; confirm GPS evidence unchanged.
10. Send to Finance; confirm no ledger/payment posting from FO.

## Intentionally unchanged

- My Field Work layout / lifecycle
- Manager Overview, Field Work, Live Tracking, Settings redesigns
- External Attendance API
- Finance payment modules
