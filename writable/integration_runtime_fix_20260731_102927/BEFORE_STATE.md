# Before State

Run ID: `20260731_102927`  
Baseline captured before application or registry changes. Database dumps were completed before the SQL patch.

## Runtime defects

- `app/Config/Procurement_Database.php` selected `procrument_db`.
- `app/Config/Procurement_Native_Database.php` independently selected the same misspelled database.
- The live database was `procurement_db`; `procrument_db` did not exist.
- Procurement `/test-db` returned a JSON failure and normal Procurement models could not connect.
- Finance routes/controllers used `APIs\V1\finance`, while the configured PSR-4 root was singular `Api`.
- `GET /index.php/api/v1/finance/health` returned HTTP 404.
- `Config\ErpIntegration` did not exist although Finance, Procurement, Inventory API client, and DMS services referenced it.
- `App\Models\Procurement\ProcurementItemReferenceModel` did not exist although a Procurement item consumer instantiated it.
- No application CLI command directory, Spark front controller, retry sidecar, attempt history, lock, or dead-letter store existed.
- Some legacy consumption occurred on page load or through manually called batch methods.

## Module entitlement baseline

`erp_db.erp_modules` marked Inventory, Procurement, and Finance globally active.

`erp_db.erp_company_module_subscriptions` had six rows:

| Brand | Inventory | Procurement | Finance |
|---:|---|---|---|
| 1 | active/internal_erp | active/internal_erp | missing |
| 2 | active/internal_erp | active/internal_erp | missing |
| 3 | active/internal_erp | active/internal_erp | missing |

`procurement_db.proc_module_integrations` contained 0 rows. Procurement therefore classified Finance as not subscribed/manual-only.

## Integration message baseline

The 119 rows in `erp_module_integration_requests` were unchanged at the start of the run:

| Status | Count |
|---|---:|
| pending | 12 |
| approved | 16 |
| processing | 30 |
| completed | 61 |

No historical message was eligible for automatic replay.

## Business table row-count baseline

| Metric | Count |
|---|---:|
| Inventory stock ledger | 784 |
| Inventory stock vouchers | 691 |
| Procurement sourcing requests | 46 |
| Procurement RFQs | 15 |
| Procurement quotations | 13 |
| Procurement purchase orders | 13 |
| Procurement goods receipts | 4 |
| Procurement vendor invoices | 43 |
| Finance vouchers | 130 |
| Finance GL entries | 167 |

## Database backups

Backups are under `database_backups/` and were created with `mysqldump --single-transaction --skip-lock-tables --routines --triggers --hex-blob`.

| Backup | Bytes | SHA-256 |
|---|---:|---|
| inventory_db_before.sql | 2,901,849 | `4FBAD098B0ECCF8F6BAB67B43DFFA0E5F66FFD844351D3B20EBC17333E31884B` |
| procurement_db_before.sql | 878,314 | `C02C5B4C8D8B372FF19FE74A60353CB3E398C0C605D7D463808CB161E9F5D719` |
| finance_db_before.sql | 2,040,572 | `F860FF395DF6C5C2F252D3EEF9A8FABBE9E66C0B6D0A314447562894447532D4` |
| erp_db_before.sql | 1,397,520 | `75B598188ACFA749C0BF5C0C6118B32203DE9C725E1B12719C7CCE673387F9FD` |

Equivalent backup command, with credentials supplied securely rather than on the command line:

```powershell
mysqldump --host=127.0.0.1 --port=3306 --user=<user> --single-transaction --skip-lock-tables --routines --triggers --hex-blob --default-character-set=utf8mb4 --result-file=<database>_before.sql <database>
```
