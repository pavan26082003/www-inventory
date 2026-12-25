# Finance Integration Configuration Audit

## Missing dependency

`Config\ErpIntegration` was absent. It was referenced by Finance three-way matching, item MIR consumption, bank/vendor callbacks, credit-note callbacks, integration cutover, native writeback guards, Inventory API client, Procurement item/payment consumers, and DMS.

The expected methods found in live call sites were:

- `apiOnly()`
- `consumersEnabled()`
- `moduleApiKey()`
- `inventoryApiBase()`

The missing class could be caught in some call sites but caused fatal or secondary error paths in others.

## Correction

`app/Config/ErpIntegration.php` is now the single runtime integration policy. It does not duplicate module subscription data. Entitlements remain in ERP tables.

Safe defaults:

| Setting | Default | Reason |
|---|---|---|
| API-only | true | Prevent direct cross-module database writeback where guarded |
| Consumers enabled | false | Prevent automatic message processing |
| Legacy page/batch consumers | false | Prevent page loads from replaying old MIR rows |
| Historical replay | false | Requires separate explicit authorization |
| New-message boundary | unset | Write mode fails closed until configured |
| Maximum attempts | 5 | Bounded retry |
| Retry base | 60 seconds | Exponential backoff |
| Stale lock | 900 seconds | Recover abandoned per-message locks |

Invalid booleans, integers, timestamps, URLs, and required API keys produce clear exceptions. Empty optional module API values remain unavailable rather than receiving fabricated credentials or URLs.

The missing `ProcurementItemReferenceModel` was also implemented with an idempotent reference table. No item event was processed and the table remains empty.

## Historical replay guard

New-message writes require:

1. `ERP_INTEGRATION_CONSUMERS=1`, and
2. either `ERP_INTEGRATION_MIN_MESSAGE_ID` or `ERP_INTEGRATION_NOT_BEFORE`.

Historical mode additionally requires:

1. `ERP_INTEGRATION_ALLOW_HISTORICAL_REPLAY=1`, and
2. CLI `--allow-historical`.

Legacy Procurement/Finance item/payment loops now skip any row outside the configured new-message boundary. Finance page-triggered batch intake is disabled unless the separate legacy batch flag is explicitly enabled.

## Instantiation validation

The following services instantiated without performing a business write:

- `FinanceModuleErpBridgeService`
- `FinanceItemMirConsumerService`
- `FinanceThreeWayMatchService`
- `FinanceVoucherModuleSyncService`
- `FinanceBankPaymentCallbackService`

The actual Inventory HTTP call used by three-way matching was not executed because that would require a real business invoice/PO/GRN scenario and configured API credentials. No voucher was created or posted.

## Result

Finance integration service foundation: **PASS**. End-to-end three-way matching remains a Phase 2 live-test item.
