# Validation Results

## Static validation

| Check | Result |
|---|---|
| PHP lint for changed application/API/test files | PASS, 66 files, 0 syntax failures |
| Legacy `procrument_db` references under `app`/`API` | PASS, 0 remain |
| Legacy `APIs\V1\finance` references under `app`/`API` | PASS, 0 remain |
| Finance concrete controller autoload | PASS, 29/29 |
| Finance API literal route target resolution | PASS, 126/126 |
| Missing `Config\ErpIntegration` | PASS, class exists |
| Missing `ProcurementItemReferenceModel` | PASS, class exists |
| SQL patch syntax/installation on MySQL 8 | PASS |
| PHP 7.4 feature scan on changed code | PASS; no PHP 8-only syntax/API introduced (two scanner hits were reviewed as ordinary `->match()` method calls) |

The installed CLI is PHP 8.2.31. No PHP 7.4 executable was available, so PHP 7.4 compatibility was assessed statically and not executed under a 7.4 runtime.

## Automated read-only validation script

Command:

```text
php tests/integration_runtime/validate_runtime_foundation.php
```

Result: **8 passed, 0 failed**.

Passed checks:

1. Procurement database group selects `procurement_db` and executes a real query.
2. Procurement sourcing, RFQ, quotation, PO, invoice, GRN/health reads succeed through the application model/config path.
3. All concrete Finance API controllers autoload.
4. All parsed Finance API route targets resolve.
5. Integration configuration returns safe defaults.
6. Five Finance integration services instantiate.
7. Brand-1 module subscription diagnostic passes.
8. Consumer schema exists and all new runtime/reference tables are empty.

## HTTP runtime validation

| Request | Result | Interpretation |
|---|---|---|
| `GET /index.php/procurement/health?brand_id=1` | HTTP 200 | Real `procurement_db` query proof and workflow counts |
| `GET /index.php/api/v1/finance/health` | HTTP 200 | Finance namespace, route, controller and service bootstrap work |
| `GET /index.php/api/v1/finance/users/me` | HTTP 502 | Route/controller resolves; external factor-user dependency unavailable |
| `GET /index.php/api/v1/inventory/health` | HTTP 200 | Existing Inventory health preserved |

No authenticated UI workflow was executed. The HTTP 502 is not reported as an authenticated Finance success.

## Consumer validation

```text
php spark integrations:consume --dry-run --limit 50
```

Result: PASS for no-write inspection. Fifty rows were classified. No runtime state, attempt, lock, target, or business row was written.

Write mode remains intentionally unavailable because consumer enablement and a new-message boundary are not configured.

## State-preservation validation

MIR counts stayed:

- pending 12
- approved 16
- processing 30
- completed 61

Business baseline stayed:

- Inventory ledger 784; vouchers 691
- Procurement sourcing 46; RFQ 15; quotations 13; POs 13; GRNs 4; invoices 43
- Finance vouchers 130; GL entries 167

No real Finance voucher, Inventory movement, Procurement workflow record, expected inbound, invoice payment, return, replacement, or refund was created or changed.
