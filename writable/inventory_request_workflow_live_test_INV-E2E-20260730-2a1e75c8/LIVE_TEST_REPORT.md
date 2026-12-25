# LIVE E2E TEST REPORT — PASS

## Verdict: **PASS**

Defects A (settings DB connection) and B (affected_rows after statement close) are fixed. Duplicate Outbound creation is idempotent. Full workflow through POD completed with official `saveStockIn`, then cleanup restored the exact pre-test snapshot (0 remaining test records).

Evidence: `writable/inventory_request_workflow_live_test_INV-E2E-20260730-2a1e75c8/`

---

## 1. Root causes

### Defect A — Inventory settings wrong database
`InventorySettingsModel` used `Config\Database::connect()` (default group → `factor_db2`). Table `inventory_settings` lives in `inventory_db`, so official stock posting via `InventoryWorkflowPolicy` → settings lookup failed with `Table 'factor_db2.inventory_settings' doesn't exist`.

### Defect B — affected_rows lost after statement close
`InventoryBaseModel::executeStatement()` closed the mysqli statement before callers read `$this->db->affected_rows`. After close, connection `affected_rows` becomes `-1`. `consumeLinkedReservationAllocation()` treated that as zero rows and threw *“The source reservation no longer has enough open quantity.”* even when the UPDATE matched one row.

### Secondary — duplicate Outbound allocation drift
`createOutboundFromRequest()` returned an existing open Outbound and called `linkReservationsForDispatch(..., replaceOpenAllocations=true)`, which released open allocations then re-added qty onto the same row (`allocated_qty += use`) without clearing `released_qty` → artefact `allocated_qty=120 / released_qty=60`.

---

## 2. Exact changed files

| File | Change |
|------|--------|
| `app/Models/Inventory/InventorySettingsModel.php` | Connect via `Inventory_Database::ci()` |
| `app/Models/Inventory/InventoryBaseModel.php` | Add `executeAffectingStatement()` |
| `app/Models/Inventory/InventoryOutboundOperationsModel.php` | Consume uses returned affected rows; link reactivation/idempotency; default `replaceOpenAllocations=false` |
| `app/Models/Inventory/InventoryRequestSupplyPlanningModel.php` | Idempotent retry vs partial second Outbound |
| `writable/sql/inventory_outbound_reservation_allocation_idempotency_v2.sql` | Ensures unique `(brand_id, dispatch_line_id, reservation_item_id)` |

**Audited but not changed:** `InventoryAccessModel` / `InventoryDashboardModel` still call `Database::connect()` for multi-DB resolution; they already resolve inventory/ERP groups intentionally and do not read `inventory_settings` through the default `factor_db2` connection.

---

## 3. Affected-row handling (Defect B)

```php
protected function executeAffectingStatement(string $sql, array $params = array()): int
{
    $stmt = $this->prepareAndExecute($sql, $params);
    if (!$stmt) {
        return -1;
    }
    $affected = (int) $stmt->affected_rows;
    $stmt->close();
    return $affected;
}
```

`executeStatement()` remains boolean-compatible for existing callers. `consumeLinkedReservationAllocation()` now checks the returned count (`> 0` success, `<= 0` domain failure). SQL guards (brand, reservation, allocation, open qty) are unchanged.

---

## 4. Database-connection change (Defect A)

```php
use Config\Inventory_Database;
// ...
public function __construct()
{
    $this->db = Inventory_Database::ci(); // inventory_db
}
```

`numberingDb()` still falls back to ERP groups for `erp_numbering_sequences` only.

---

## 5. Duplicate Outbound idempotency

1. Compute unlinked reserved qty first.
2. If unlinked = 0 and an open Outbound exists → return `already_exists` and link with `replaceOpenAllocations=false` (no release/reallocate).
3. If unlinked > 0 → create a **new** Outbound for the remaining qty (partial fulfilment).
4. Existing allocation rows that were released are reactivated by resetting `allocated_qty = consumed + use` and `released_qty = 0`, never `allocated += use` on top of prior released qty.

---

## 6. SQL patch

`writable/sql/inventory_outbound_reservation_allocation_idempotency_v2.sql`  
Applied: unique key `uq_outbound_reservation_item` **already present** (from v1). Patch is idempotent.

---

## 7. Targeted test results

Directory: `writable/inventory_defect_fix_regression_20260730/`

| Test | Result |
|------|--------|
| A — Settings → `inventory_db` + official `saveStockIn` | **PASS** |
| B — `executeAffectingStatement` match=1 / no-match=0; after close db=-1; guard throws | **PASS** |
| C — Retry createOutbound: `already_exists`, allocated=60, released=0 | **PASS** |
| D — Partial 60 then 40; total open allocated=100 | **PASS** |

Verdict: **PASS** (`REGRESSION_RESULTS.json`)

---

## 8. New live E2E run ID

`INV-E2E-20260730-2a1e75c8`

---

## 9–10. Workflow results and stock quantities

| Step | Result | Stock (on_hand / reserved / available) |
|------|--------|------------------------------------------|
| Resolve item 26 (`TST-ITM-0001` / `TST-BX-ECO-0001`) | PASS | — |
| Pre-test snapshot | PASS | 0 / 0 / 0 (no balance row) |
| Official stock-in 100 (voucher **113**) | PASS | 100 / 0 / 100 |
| Create+submit request **171** (`REQ-00047`) | PASS | unchanged |
| Approve | PASS | unchanged |
| Supply plan **8** (stock alloc 60) | PASS | unchanged |
| Reserve 60 (reservation **15**) | PASS | 100 / 60 / 40 |
| Create Outbound **10** + allocation **9** | PASS | 100 / 60 / 40 |
| Retry create Outbound | PASS (`already_exists`) | allocated=60, released=0 (no 120/60 artefact) |
| Pick 60 | PASS | 100 / 60 / 40 |
| Pack 60 (package **2**) | PASS | 100 / 60 / 40 |
| Post stock-out | PASS | **40 / 0 / 40** |
| Retry stock-out | PASS (1 voucher; no second reduction) | 40 / 0 / 40 |
| Gate-out (gate pass **11**) | PASS | request still not completed |
| POD (proof **1**) | PASS | request `completed` / `fully_delivered` |
| Foreign scope | PASS (blocked; hash unchanged) | — |
| Cleanup | PASS | 0 / 0 / 0 |

---

## 11. Voucher and ledger IDs

| Role | Voucher | Ledger (from manifest) |
|------|---------|------------------------|
| Temp stock-in | **113** | 129 |
| Stock-out | **114** | 131 |
| Cleanup compensate | **115** | 132 |

Exactly one stock-out voucher for dispatch 10; voucher line qty 60; one stock-out ledger movement for the dispatch.

---

## 12. Duplicate create-Outbound result

```json
{
  "already_exists": true,
  "allocated_qty": 60,
  "released_qty": 0,
  "open_qty": 60
}
```

---

## 13. Duplicate stock-out result

- Message: `Reservation links cannot be changed after stock-out.`
- Voucher count remained **1**
- On-hand unchanged at 40

---

## 14. POD and completion

- Delivered qty = 60, returned = 0, net = 60
- `request_status` = `completed`
- `fulfillment_status` = `fully_delivered`
- Outbound delivered/closed

After stock-out (before POD): `request_status=in_progress`, `fulfillment_status=dispatched`.

---

## 15–16. Cleanup / remaining records

- Cleanup mandatory path ran successfully
- `verify_cleanup.php` → **CLEAN**, remaining total = **0**
- Item Master 26 unchanged (`TST-ITM-0001` / `TST-BX-ECO-0001` / active)
- Brand table counts match pre-test (difference 0)
- Foreign request hash match = true

---

## 17. PASS or FAIL

**PASS**

Criteria met:
- Official stock-in service works (`posted_via=official_InventoryStockControlModel`)
- Reservation consume works
- Stock-out succeeds
- Duplicate Outbound idempotent
- Duplicate stock-out idempotent
- Gate-out + POD complete the request
- Foreign scope blocked
- Cleanup leaves zero test records
- Stock/counts return to pre-test snapshot

---

## 18. Remaining limitations

- Stock-out retry rejects with a stage/link message rather than a dedicated “already stocked out” idempotent success payload; behaviour is safe (no duplicate voucher/ledger/balance change).
- Unique allocation index was already present from v1; v2 patch only re-asserts it.
- `InventoryAccessModel` / `InventoryDashboardModel` still use multi-group `Database::connect()` resolvers (intentionally); not changed because they do not misuse `inventory_settings` on `factor_db2`.
