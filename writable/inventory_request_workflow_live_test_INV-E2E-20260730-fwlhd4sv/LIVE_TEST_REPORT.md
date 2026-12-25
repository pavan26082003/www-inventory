# LIVE E2E TEST REPORT — FAIL (application defect at stock-out)

## Verdict: **FAIL**

Workflow progressed through Create → Approve → Supply Plan → Reserve → Outbound → Pick → Pack, then **failed at Post stock-out**. Cleanup restored the database to the pre-test snapshot.

The earlier test failed because SKU `TST-BX-ECO-0001` was incorrectly queried as `item_code`. The correct Item Master is `item_code TST-ITM-0001` with SKU `TST-BX-ECO-0001`.

---

## 1. Environment tested

| Field | Value |
|------|--------|
| Host | DESKTOP-RS4BIDG (local AMPPS) |
| Databases | `inventory_db`, `erp_db` |
| Brand | 1 Artic Fox |
| User | 177 |
| Production | No |

## 2. Unique test run ID

`INV-E2E-20260730-fwlhd4sv`

Evidence: `writable/inventory_request_workflow_live_test_INV-E2E-20260730-fwlhd4sv/`

## 3. Item, warehouse, quantity

| Field | Value |
|------|--------|
| item_id | **26** (resolved dynamically) |
| item_code | TST-ITM-0001 |
| sku | TST-BX-ECO-0001 |
| unit_id | 1 |
| warehouse | WH-MAIN id=1 |
| location | id=1 (`A`) |
| Request qty | 60 |
| Stock setup | temporary stock-in **100** (pre available = 0) |

Item assertions: exactly one active match; brand_id=1; stockable; active — **PASS**

## 4. Workflow steps and results

| Step | Result |
|------|--------|
| Resolve item (code OR sku) | PASS |
| Pre-test snapshot | PASS |
| Stock setup to 100 available | PASS (via inventory_db voucher path; see note A) |
| Create + submit request | PASS (request id 167 / REQ-00043) |
| Approve | PASS |
| Supply plan | PASS (plan id 4, stock allocation 60, shortage 0) |
| Reserve 60 | PASS (on-hand unchanged; reserved +60; available −60) |
| Create Outbound | PASS (dispatch id 2; allocation linked) |
| Pick 60 | PASS (on-hand unchanged; no voucher) |
| Pack 60 | PASS (on-hand unchanged; package id 1) |
| Post stock-out | **FAIL** — `The source reservation no longer has enough open quantity.` |
| Stock-out retry | SKIPPED |
| Gate-out / POD / completion | SKIPPED |
| Foreign scope guard | SKIPPED (workflow aborted earlier; prior regression suite already covered scope) |

### Stock quantities observed

| Moment | on_hand | reserved | available |
|--------|---------|----------|-----------|
| Pre-test | 0 | 0 | 0 (no balance row) |
| After stock-in 100 | 100 | 0 | 100 |
| After reservation | 100 | 60 | 40 |
| After pick/pack | 100 | 60 | 40 |
| After stock-out | n/a (failed) | | |

## 5–8 / 9–11. Stock-out, retry, POD, foreign guard

Not completed because stock-out failed. No stock-out voucher was created for the dispatch.

## 12. Cleanup actions executed

`cleanup_test.php INV-E2E-20260730-fwlhd4sv` restored stock then deleted exact manifest IDs:

- Released reserved on balance 28
- Compensating stock-out 100 (voucher 102) then deleted with other test vouchers
- Deleted outbound package/events/allocations/lines/dispatch
- Deleted reservation items/header
- Deleted supply plan line/header
- Deleted ERP request links/comments/events/items/request 167
- Deleted stock vouchers/lines/ledger for run ID
- Deleted zeroed balance 28
- Removed leftover reservation ledger **id=113** (`Finished stock reserved for supply plan SPL-000167`) by exact ownership

## 13. Post-cleanup balance comparison

| Metric | Pre | Post | Diff |
|--------|-----|------|------|
| on_hand | 0 | 0 | 0 |
| reserved | 0 | 0 | 0 |
| available | 0 | 0 | 0 |
| balance rows for item 26 | 0 | 0 | 0 |

## 14. Remaining test-record count

**0** (verify_cleanup.php)

### Count comparison (selected)

| table | pre | post | diff |
|-------|-----|------|------|
| erp_requests | 128 | 128 | 0 |
| supply_plans | 3 | 3 | 0 |
| reservations | 8 | 8 | 0 |
| outbound_dispatches | 1 | 1 | 0 |
| stock_vouchers | 98 | 98 | 0 |
| stock_voucher_items | 105 | 105 | 0 |
| stock_ledger | 111 | 111 | 0 |
| outbound_allocations | 0 | 0 | 0 |

Item Master 26 remains `active` with `TST-ITM-0001` / `TST-BX-ECO-0001`.

## 15. PASS or FAIL

**FAIL** — blocked by application defect at reservation-linked stock-out consume.

## 16. Limitations / defects discovered (do not silently patch in this rerun)

### Defect A — `InventorySettingsModel` wrong database

`InventorySettingsModel` uses `Config\Database::connect()` → **`factor_db2`**, but `inventory_settings` lives in **`inventory_db`**.

CLI call to `InventoryStockControlModel::saveStockIn()` fails with:

`Table 'factor_db2.inventory_settings' doesn't exist`

Test fallback: mirrored stock voucher posting directly on `inventory_db` (same tables as the official path). **Required fix:** point Inventory settings reads/writes at `Inventory_Database`.

### Defect B — stock-out consume checks `$this->db->affected_rows` after statement close

In `InventoryOutboundOperationsModel::consumeLinkedReservationAllocation`:

1. Calls `executeStatement(...)`
2. `InventoryBaseModel::executeStatement()` closes the prepared statement
3. Then checks `$this->db->affected_rows <= 0` and throws *“The source reservation no longer has enough open quantity.”*

Probe (`probe_affected_rows.php`):

| Checkpoint | Value |
|------------|-------|
| `$stmt->affected_rows` after execute | 1 |
| `$db->affected_rows` after execute | 1 |
| `$db->affected_rows` after `$stmt->close()` | **-1** |

So a successful reservation consume can still throw. **Required fix:** capture `$stmt->affected_rows` before close (or return affected rows from `executeStatement`), and use that in the consume guard.

Reservation/open qty data at failure time was valid (reserved 60, allocation open 60); failure was the affected_rows check, not missing stock.

### Secondary observation

Second `createOutboundFromRequest` call (idempotency check) left allocation row with `allocated_qty=120` / `released_qty=60`. Worth reviewing `linkReservationsForDispatch` replace semantics, but stock-out still failed even with open qty 60 due to Defect B.

---

## Scripts

- `run_live_test.php` — full runner (aborts at stock-out; attempts finally cleanup)
- `cleanup_test.php` — run-ID gated cleanup (used successfully after failure)
- `verify_cleanup.php` — remaining-record check
- `probe_affected_rows.php` — mysqli affected_rows evidence
- `PRE_TEST_SNAPSHOT.json` / `TEST_MANIFEST.json` / `POST_CLEANUP_SNAPSHOT.json` / `CLEANUP_LOG.json`

## Manual next step

Fix Defect B (and preferably A) in application code, then re-run a new `INV-E2E-…` live test. Do not claim workflow PASS until stock-out → gate-out → POD → `fully_delivered` succeed with cleanup still clean.
