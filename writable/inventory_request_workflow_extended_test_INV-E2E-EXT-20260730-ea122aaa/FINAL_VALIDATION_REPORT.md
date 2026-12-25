# FINAL VALIDATION REPORT — Inventory Extended Live Suite

## Overall verdict: **PASS**

All five scenarios passed with cleanup restoring exact pre-test stock and brand table counts (remaining scenario records = 0 each).

Evidence root: `writable/inventory_request_workflow_extended_test_INV-E2E-EXT-20260730-ea122aaa/`

Validation type: **service-level CLI + database validation** (not browser / not HTTP API harness).

---

## 1. Environment

| Field | Value |
|------|--------|
| PHP | 7.4.33 |
| Framework | CodeIgniter 4 |
| MySQL | 8.0.46 (AMPPS local) |
| Databases | `inventory_db`, `erp_db` |
| brand_id | 1 |
| user_id | 177 |
| Production | No |

## 2. Suite ID

`INV-E2E-EXT-20260730-ea122aaa`

Child run IDs:

- `…-PARTIAL`
- `…-SHORTPICK`
- `…-CANCEL`
- `…-RETURN`
- `…-CONCURRENCY`

## 3. Item, warehouse and user

| Field | Value |
|------|--------|
| item_id | **26** (resolved dynamically) |
| item_code | TST-ITM-0001 |
| sku | TST-BX-ECO-0001 |
| warehouse | WH-MAIN **id=1** |
| location | **id=1** |
| user | 177 |

## 4. Permanent SQL patch location

Deployment path (not `writable/sql`):

1. `Inventory/DB/patches/2026_07_30_inventory_request_outbound_reservation_link_v1.sql`
2. `Inventory/DB/patches/2026_07_30_inventory_outbound_reservation_allocation_idempotency_v2.sql`
3. Updated PHP models
4. Cache / OPcache clear

Install notes: `Inventory/DB/patches/README.md`  
Also updated: `writable/inventory_request_workflow_regression_20260730/VALIDATION_REPORT.md` §11

Unique index `uq_outbound_reservation_item` confirmed present on `inventory_outbound_reservation_allocations`.

## 5. Duplicate stock-out response

Implemented in `InventoryOutboundOperationsModel::postStockOut()`:

```json
{
  "success": true,
  "already_posted": true,
  "message": "This Outbound has already been posted to stock.",
  "voucher_id": <existing>
}
```

Observed on PARTIAL (and RETURN) retry:

- `already_posted` = true
- voucher unchanged (e.g. PARTIAL voucher **165**)
- no second ledger / stock reduction / reservation consume

## 6. Scenario 1 — Partial stock — **PASS**

| Check | Result |
|------|--------|
| Request 100 with only 60 available | plan stock alloc 60, shortage 40 |
| Reserve / first Outbound | qty **60** only |
| No second Outbound for unreserved 40 | retry → `already_exists` for linked 60 |
| Deliver 60 | `partially_delivered`, request **not** completed |
| Stock after in / reserve / out | 60/0/60 → 60/60/0 → **0/0/0** |

Key IDs: request **209**, plan **45**, reservation **49**, dispatch **32**, stock-out voucher **165**, gate **20**, POD **9**

## 7. Scenario 2 — Short pick — **PASS**

| Check | Result |
|------|--------|
| Pick 55 / pack 55 | OK |
| Pack 60 blocked | “Packed quantity cannot exceed picked quantity.” |
| Stock-out 55 (not 60) | voucher **167** |
| Remaining 5 | Policy **A**: reservation stays open; outbound link released |
| Second Outbound for remaining 5 | dispatch **34** created (not fully executed) |
| POD 55 | `partially_delivered`, not completed |

Short-pick reason on package notes: *Physical count shortage during controlled E2E test*

Stock after out: on_hand **5**, reserved **5**, available **0**

Code fix applied (required for short-pick stock-out): `syncDispatchStageFromLines` treats pack-complete-vs-picked as `packed` so short packs can post.

## 8. Scenario 3 — Cancellation — **PASS**

| Check | Result |
|------|--------|
| Cancel after pick/pack, before stock-out | no stock-out voucher |
| on_hand | unchanged at 60 |
| reserved | remains 60 on request |
| allocation | released on cancelled Outbound |
| Cancelled stock-out blocked | yes |
| Replacement Outbound | new dispatch, open alloc **60**, no qty drift |
| Cancelled Outbound preserved | workflow_stage=`cancelled` |

## 9. Scenario 4 — Delivery return — **PASS**

| Check | Result |
|------|--------|
| Full workflow to POD | completed / fully_delivered |
| Return 10 + receive | returned=10, net=50, on_hand **+10** |
| Request reopen | not completed; `partially_delivered` |
| Retry createReturn (same remarks) | `already_exists` |
| Retry receiveReturn | no second stock increase |
| POD history | preserved |

Key IDs: request **212**, dispatch **37**, return **4**, stock-out voucher **172**

## 10. Scenario 5 — Concurrency — **PASS**

Two PHP processes (`proc_open`) + barrier; official `reserveFinishedStock`; 3 repetitions.

| Rep | A reserved | B reserved | Balance reserved |
|-----|------------|------------|------------------|
| 1 | 70 | 30 | **100** |
| 2 | 30 | 70 | **100** |
| 3 | 30 | 70 | **100** |

Never 70+70. available = on_hand − reserved held. No duplicate active reservation headers per request.

Code fix applied (required for concurrency): balance `SELECT … FOR UPDATE` + conditional `UPDATE … WHERE available_quantity >= ?` via `executeAffectingStatement`.

## 11–16. Stock / IDs summary

See each `SCENARIO_REPORT.md` and `SUITE_RESULTS.json` for full stage balances and ID maps. Highlighted above.

## 17–19. Cleanup / remaining / counts

| Scenario | Cleanup | Remaining | Balance match | Counts match |
|----------|---------|-----------|---------------|--------------|
| PARTIAL | OK | 0 | yes | yes |
| SHORTPICK | OK | 0 | yes | yes |
| CANCEL | OK | 0 | yes | yes |
| RETURN | OK | 0 | yes | yes |
| CONCURRENCY | OK | 0 | yes | yes |

Item Master 26 unchanged. No TRUNCATE / FK disable / broad deletes.

## 20–21. PASS/FAIL

| Scenario | Verdict |
|----------|---------|
| PARTIAL | **PASS** |
| SHORTPICK | **PASS** |
| CANCEL | **PASS** |
| RETURN | **PASS** |
| CONCURRENCY | **PASS** |
| **Overall** | **PASS** |

## 22. Remaining limitations

- Suite is CLI/service-level only; no browser UI walkthrough claimed.
- Short-pick reason is recorded on package notes (line progress API has no dedicated reason field).
- Return create idempotency is keyed by identical non-empty `remarks` (safe for tagged E2E retries; legitimate later returns with different remarks still allowed).
- Concurrent plan generation remains sequential; only reservation commits were parallelized (the contended write path).
- Foreign-scope check ran once during PARTIAL (existing non-Inventory request blocked; hash unchanged).

## Static checks

- `php -l` on suite scripts + changed models: clean
- Unique index present
- No JS changes in this phase
- Brand isolation retained via `brand_id` filters

## Application code changed in this phase (beyond tests)

| File | Why |
|------|-----|
| `InventoryOutboundOperationsModel.php` | `already_posted` stock-out; short-pick stage; return create idempotency by remarks |
| `InventoryRequestSupplyPlanningModel.php` | Concurrent reservation locking |
| `Inventory/DB/patches/*` | Permanent patch home + README |
| Regression VALIDATION_REPORT install order | Point to permanent patches |
