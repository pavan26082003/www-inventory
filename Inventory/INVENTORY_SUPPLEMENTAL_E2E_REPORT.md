# Inventory Supplemental E2E Report (OS-02 + TR-02)

- **Run ID:** INV-SUP-E2E-20261002-115932-3c45cf
- **Prefix:** `INV-SUP-E2E-3c45cf-`
- **Started:** 2026-10-02T11:59:32-05:00
- **Finished:** 2026-10-02T12:01:19-05:00
- **Clone:** `inventory_sup_e2e_20261002_115932`
- **runtime_e2e_passed:** 6
- **runtime_e2e_failed:** 0
- **structural_passed:** 0
- **not_executed:** 0
- **Live unchanged:** YES
- **Verdict:** Inventory automated custody coverage complete — ready for operator UAT

## Commands executed
- `cmd /c C:\Program Files\Ampps\mysql\bin\mysqldump.exe -h127.0.0.1 -uroot -pmysql --single-transaction --routines --triggers --set-gtid-purged=OFF inventory_db > C:\Users\ADMIN\AppData\Local\Temp\inventory_sup_e2e_202…`
- `cmd /c C:\Program Files\Ampps\mysql\bin\mysql.exe -h127.0.0.1 -uroot -pmysql inventory_sup_e2e_20261002_115932 < C:\Users\ADMIN\AppData\Local\Temp\inventory_sup_e2e_20261002_115932.sql…`
- `php Inventory/CLI/run_inventory_supplemental_e2e.php`

## Scenarios
- `OS-02-A` [runtime_e2e/PASS] Batch-controlled opening stock + idempotency + no duplicate custody
- `OS-02-B` [runtime_e2e/PASS] Expiry-controlled opening + invalid/missing/expired rejection
- `OS-02-C` [runtime_e2e/PASS] Serial-controlled opening stock + uniqueness + validation
- `OS-02-RECON` [runtime_e2e/PASS] Tracked opening stock reconciliation
- `TR-02` [runtime_e2e/PASS] Controlled inter-warehouse transfer full custody chain + partial wave
- `TR-02-RECON` [runtime_e2e/PASS] Controlled transfer reconciliation

## Evidence IDs
```json
{
    "OS-02-A": {
        "voucher_id": 3910,
        "batch_id": 38,
        "batch_no": "INV-SUP-E2E-3c45cf-LOT-A1",
        "on_hand": 12
    },
    "OS-02-B": {
        "voucher_id": 3912,
        "batch_id": 39,
        "expiry_date": "2027-03-31",
        "already_expired_policy": "rejected during opening-stock posting"
    },
    "OS-02-C": {
        "voucher_id": 3913,
        "serial_ids": [
            171,
            172,
            173
        ],
        "serials": [
            "INV-SUP-E2E-3c45cf-S1",
            "INV-SUP-E2E-3c45cf-S2",
            "INV-SUP-E2E-3c45cf-S3"
        ]
    },
    "OS-02-RECON": {
        "voucher_without_lines": 0,
        "line_without_ledger": 0,
        "tracked_balance_without_identity": 0,
        "serial_available_without_stock": 0,
        "duplicate_serials": 0,
        "expired_available": 0,
        "opening_idempotent_dup_vouchers": 0
    },
    "TR-02": {
        "demand_id": 2,
        "dispatch_id": 66,
        "dispatch2_id": 67,
        "stock_out_voucher_id": 3916,
        "inbound_id": 95,
        "inbound2_id": 96,
        "putaway_task_id": 5,
        "source_before": 20,
        "source_after": 10,
        "dest_before": 0,
        "dest_after": 10,
        "same_warehouse_rejected_or_deferred": false
    },
    "TR-02-RECON": {
        "negative_stock": 0,
        "duplicate_source_stockout": 0,
        "orphan_inbound": 0,
        "inbound_without_stockout": 0,
        "open_reservation_after_complete": 0
    }
}
```

## Failures
- None

## Cleanup proof
- `DROP DATABASE IF EXISTS inventory_sup_e2e_20261002_115932`

## Live fingerprint proof
- Equality: `identical`
- Balances before: `{"count":1333,"on_hand":208375,"reserved":1,"available":208360}`
- Balances after: `{"count":1333,"on_hand":208375,"reserved":1,"available":208360}`
- Items before/after: `1335` / `1335`
- Batches before/after: `34` / `34`
- Serials before/after: `111` / `111`

## Final verdict

**Inventory automated custody coverage complete — ready for operator UAT**
