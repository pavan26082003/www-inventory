# Procurement Database Configuration Audit

## Exact defect

The live Procurement database is `procurement_db`, but two separate configuration sources defaulted to `procrument_db`:

- `app/Config/Procurement_Database.php`
- `app/Config/Procurement_Native_Database.php`

No `.env` file was present and no `PROCUREMENT_DB_DATABASE` process override was set, so the misspelled default was effective. The runtime connection failed because that database does not exist.

Procurement models primarily extend `ProcurementBaseModel`, which previously constructed an ad-hoc array from `Procurement_Database`. The payment consumer and health controller did the same. Native Procurement access kept another independent credential/database set.

Several ERP-side Procurement models also tried `erp`, then `default`, and finally the Procurement connection when the ERP connection failed. This could read or write the wrong owner database without a clear error.

## Correction

The one authoritative connection group is now:

```text
Config\Database::$procurement
group name: procurement
database: procurement_db
```

Supported environment overrides:

- `PROCUREMENT_DB_HOST`
- `PROCUREMENT_DB_PORT`
- `PROCUREMENT_DB_DATABASE`
- `PROCUREMENT_DB_USERNAME`
- `PROCUREMENT_DB_PASSWORD`
- `PROCUREMENT_DB_CHARSET`

`Procurement_Database` is now only a compatibility adapter exposing the group name/configuration. `Procurement_Native_Database` reads that group rather than defining credentials again. `ProcurementBaseModel` and the payment consumer connect by the group name.

ERP-owned reads in Procurement now use `Config\ERP_Database::ci()`. The fallbacks to `default`, `factor_db`, and Procurement were removed from the inspected models.

## Files corrected

- `app/Config/Database.php`
- `app/Config/Procurement_Database.php`
- `app/Config/Procurement_Native_Database.php`
- `app/Models/Procurement/ProcurementBaseModel.php`
- `app/Models/Procurement/ProcurementWorkflowBaseModel.php`
- `app/Models/Procurement/ProcurementErpCoreModel.php`
- `app/Models/Procurement/ProcurementIncomingModel.php`
- `app/Models/Procurement/ProcurementReturnModel.php`
- `app/Models/Procurement/ProcurementSettingsModel.php`
- `app/Services/Procurement/ProcurementPaymentMirConsumerService.php`
- `app/Services/Procurement/ProcurementRuntimeDiagnosticService.php`
- `app/Controllers/Procurement/ProcurementController.php`
- `app/Config/ProcurementRoutes.php`

## Read-only validation

HTTP:

```text
GET /index.php/procurement/health?brand_id=1
HTTP 200
group=procurement
database=procurement_db
query_proof=1
```

Health-query counts for brand 1/all non-filtered rows as applicable:

| Query | Count |
|---|---:|
| Sourcing requests | 35 |
| RFQs | 11 |
| Quotations | 9 |
| Purchase orders | 10 |
| Goods receipts | 1 |
| Vendor invoices | 40 |

Direct model reads through the same base model/group also passed:

| Model read | Returned rows |
|---|---:|
| `ProcurementSourcingModel::sourcingRequests(1)` | 34 |
| `ProcurementRfqModel::rfqs(1)` | 11 |
| `ProcurementQuotationModel::quotations(1)` | 9 |
| `ProcurementPurchaseOrderModel::purchaseOrders(1)` | 10 |
| `ProcurementInvoiceModel::vendorInvoices(1)` | 8 |

Differences between raw health counts and model counts reflect model-level active/deleted/status filters, not connection failures.

## Result

Procurement database runtime: **PASS**.
