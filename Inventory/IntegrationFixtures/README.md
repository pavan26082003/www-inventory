# Inventory Integration Fixtures (local development)

These are **local development integration fixtures**.

They are not externally issued purchase orders, tax invoices, GST registrations, or Finance legal documents.

## Location of payloads

Runtime payloads for the latest Artic Fox run are stored under:

`writable/inventory_initial_data_<RUN_ID>/fixtures/procurement/`  
`writable/inventory_initial_data_<RUN_ID>/fixtures/finance/`

Manifests:

- `PROCUREMENT_FIXTURE_MANIFEST.json`
- `FINANCE_FIXTURE_MANIFEST.json`

## Contracts used

- Procurement → Inventory: `InventoryLogisticsModel::createExpectedInboundFromPurchaseOrder`  
  Request key (when MIR consumer enabled): `procurement.purchase_order.vendor_accepted`
- Finance ↔ Inventory: acknowledgement-style MIR payloads (`inventory.grn.*` / adjustment pending) without mutating Finance-owned legal tables

## Runner

Fixtures are executed by:

`php Inventory/CLI/InitialData/run_validation_suite.php`

Duplicate processing is expected to be idempotent.
