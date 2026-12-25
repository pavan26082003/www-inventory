# Final Runtime Foundation Fix Report

Run ID: `20260731_102927`  
Phase: Runtime and integration foundation only  
Date: 31 July 2026

## Executive outcome

The critical Procurement database, Finance API autoload, missing integration configuration, and Finance entitlement defects are fixed and validated. A bounded, fail-closed CodeIgniter CLI consumer/retry/dead-letter foundation is installed.

Historical messages were not replayed. No Inventory stock authority, Procurement workflow status, Finance voucher/GL record, payment, inbound, return, replacement, or refund was changed.

The runtime foundation is ready for the next reconciliation phase, but the end-to-end purchase-to-pay workflow is not yet ready for a live business test because several historical event contracts and target states remain inconsistent.

## Exact Procurement database defect and correction

The live database is `procurement_db`. Both `Procurement_Database` and `Procurement_Native_Database` independently defaulted to the misspelled `procrument_db`. There was no `.env` or process override, so the misspelled value caused live connection failure.

The authoritative connection is now `Config\Database::$procurement`, group name `procurement`, database `procurement_db`. All inspected Procurement-owned model paths use the group. Native consumers derive the same group configuration. ERP-owned Procurement reads use `ERP_Database::ci()` and no longer fall back to the default website or Procurement database.

Runtime proof:

- Procurement health: HTTP 200.
- Selected database: `procurement_db`.
- Real read-only sourcing, RFQ, quotation, PO, GRN, and invoice queries: PASS.
- Direct model reads for sourcing, RFQ, quotations, POs, and invoices: PASS.

## Exact Finance namespace/autoload defects and correction

`Autoload.php` mapped singular `Api`, but Finance routes and 30 controller/base files used plural `APIs\V1\finance`. The files now use `Api\V1\finance`; public URLs did not change.

Full autoload testing then exposed a hidden inherited signature error in `FinanceResourceApiController::validateUniversalRequestEnvelope`. Its signature now matches the base controller while preserving the optional target-module validation.

Runtime proof:

- 29 concrete Finance API controllers autoloaded.
- 126 Finance API route targets resolved to classes/methods.
- Finance health: HTTP 200.
- A protected Finance GET resolved to its controller and returned an upstream HTTP 502, not a route 404. Authenticated behavior was not claimed.

## Missing Finance integration configuration

The omitted dependency was `Config\ErpIntegration`. Call sites required API-only policy, consumer enablement, module API key, and Inventory API base URL.

The restored class is the single runtime policy and uses safe defaults:

- API-only: true
- consumers: false
- legacy page/batch consumers: false
- historical replay: false
- new-message boundary: required before write mode
- retry and stale-lock values validated
- missing required API key/URL can fail explicitly

Five Finance integration services instantiated successfully. No three-way-match business operation or voucher posting was run.

## Subscription/entitlement correction

The source of truth is the global module registry plus brand/branch subscriptions in ERP DB. Finance was globally active but absent from all existing brand subscriptions.

The SQL patch inserted Finance for brands 1, 2, and 3 because those scopes already had active Procurement subscriptions. It does not hardcode brand 1 and does not overwrite existing disabled/inactive rows.

The Procurement policy now correctly distinguishes subscribed, disabled, manual fallback, Finance approval required, and dispatch-enabled states. The brand-1 diagnostic reports Inventory, Procurement, and Finance active/internal ERP.

## Integration event-contract findings

The 13-row `INTEGRATION_CONTRACT_MATRIX.csv` records producers, consumers, payload expectations, identity fields and compatibility.

The critical payment mismatch is exact:

- Legacy Finance producer emits `finance.bank_payment.bank_payment_paid` from `FinanceBankPaymentCallbackService::notifyPaymentStatus`.
- Procurement accepts `finance.vendor_payment.*` and `finance.vendor_invoice.*`.
- Legacy bank payloads may identify the bank payment rather than carry the required Procurement `invoice_id`.
- Historical bank events often lack stable correlation/idempotency values.
- The canonical `FinanceVendorCallbackMirService` can emit `finance.vendor_payment.paid`, which the new Procurement consumer accepts.
- Its timestamp-based idempotency key is not stable across retries and must be replaced by a payment-record/version key before production activation.

Compatibility is therefore **PARTIAL**, not full.

Other deliberately unregistered historical families include Inventory purchase requests, Procurement PO to Inventory inbound, receipt callbacks, and return/replacement/settlement events. They require Phase 2 reconciliation before consumer registration.

## Consumer/retry changes

No dependable application consumer previously existed. This phase added:

- Spark CLI front controller.
- `integrations:consume` no-write/default worker.
- `integrations:diagnose` read-only entitlement/availability command.
- explicit event registry.
- per-message atomic lock and stale-lock recovery.
- attempt count and exponential retry scheduling.
- permanent/transient failure classification.
- dead-letter state and full attempt history.
- target reference/response persistence.
- correlation and idempotency storage.
- filters for target, exact key, exact message ID and limit.

No global DB lock or cross-database transaction is used. Target consumers must be idempotent; messages are completed only after target success.

Dry-run inspected 50 rows and wrote no state, attempt, target or business record.

## Messages still pending and why they were not replayed

MIR status counts remain:

- 12 pending
- 16 approved
- 30 processing
- 61 completed

`STUCK_MESSAGES.csv` contains 58 non-terminal/approval rows. The largest known groups include Inventory purchase requests, purchase returns, Procurement vendor invoices, blank-key Procurement-to-Finance rows, replacements, and Sales reservations.

They were not replayed because:

- completed/processing flags do not prove target records exist,
- some keys are blank or have no explicit registered consumer,
- PO replay could create duplicate expected inbounds,
- receipt/return replay could duplicate stock movements,
- payment replay could duplicate or misapply money,
- replacement/refund replay could duplicate stock or settlement effects, and
- current historical idempotency/correlation data is incomplete.

Read-only gap reports generated:

- 58 stuck-message rows
- 13 PO/Inventory gap rows
- 63 Finance payment writeback gap rows
- 38 return/replacement gap rows
- 126 module-state mismatch rows

## Database and transaction safety

- Four database dumps were created before SQL changes and SHA-256 hashed.
- Business row and MIR status counts were recorded before and after.
- No table was truncated, no historical row deleted, no auto-increment reset, and no foreign-key check disabled.
- SQL creates only sidecar/reference tables and subscription rows.
- Runtime tables remain empty.
- Rollback uses exact subscription IDs/timestamp and documented table removal.

## Files to change in the next phase

Do not execute these changes until the gap CSVs are reviewed and repair decisions are approved.

1. `app/Models/Inventory/InventoryLogisticsModel.php` — separate the PO-to-inbound target action from MIR status updates and expose an idempotent per-message adapter.
2. `app/Models/Procurement/ProcurementIncomingModel.php` — add target-only idempotent purchase-request intake for the worker.
3. `app/Models/Procurement/ProcurementReturnModel.php` — replace mixed pull/direct-DB return settlement callbacks with explicit target adapters.
4. `app/Services/finance/FinanceBankPaymentCallbackService.php` — publish the canonical vendor-payment event when a Procurement invoice is identified while retaining the legacy audit alias.
5. `app/Services/finance/FinanceVendorCallbackMirService.php` — use stable payment/decision record version idempotency rather than timestamps.
6. `app/Models/Inventory/InventoryPlanningModel.php` and `app/Models/Inventory/InventoryRequestsModel.php` — require schema version, stable correlation and idempotency on new requests.
7. `app/Models/Procurement/ProcurementFinanceModel.php` — require target reference acknowledgement for PO/Finance dispatch.
8. `app/Models/Procurement/ProcurementInvoiceModel.php` — standardize invoice envelope version and source/target references.
9. `app/Services/Integration/IntegrationConsumerRegistry.php` — register the above adapters only after their reconciliation tests pass.

## Remaining risks

- Enabling the Finance subscription changes future Procurement approval behavior as intended; it may expose historical UI rows with stale sync labels.
- The protected Finance user endpoint depends on an unavailable upstream service and returned HTTP 502.
- The installed runtime is PHP 8.2.31; PHP 7.4 compatibility was statically scanned but not executed on a 7.4 binary.
- Inventory target consumer availability is intentionally false until the existing consumer is separated from MIR lifecycle writes.
- The canonical payment producer is not yet wired as the only payment callback path.
- Generic MIR fulfillment/payment fields remain inconsistent and must not be bulk-corrected.
- No authenticated UI workflow or live purchase-to-pay transaction was executed.

## Readiness verdict

- Procurement runtime: **PASS**
- Finance API runtime: **PASS**
- Finance integration services: **PASS**
- Subscription detection: **PASS**
- Consumer dry-run: **PASS**
- Contract compatibility: **PARTIAL**
- Historical replay readiness: **NOT READY**
- Purchase-to-pay live-test readiness: **NOT READY**

The Phase 1 runtime foundation is restored. Phase 2 should begin with read-only review of the five reconciliation CSVs, then implement and test target-only idempotent adapters before any historical repair or controlled live transaction.
