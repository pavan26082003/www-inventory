# LIVE E2E TEST REPORT — FAIL (prerequisite missing)

## Verdict: **FAIL**

The controlled live workflow was **not executed**. Testing stopped before any Request / Reservation / Outbound / stock mutation because the required Item Master does not exist.

---

## 1. Environment tested

| Field | Value |
|------|--------|
| Host | `DESKTOP-RS4BIDG` (local AMPPS) |
| MySQL | 8.0.46 |
| Databases | `inventory_db`, `erp_db` |
| Brand | id=`1` Artic Fox |
| Test user | id=`177` `prafulsshah@yahoo.com` (active) |
| Production? | **No** — local desktop AMPPS + `app/Config/Boot/development.php` |
| CI `.env` | Not present at web root; Boot development config present |

## 2. Unique test run ID

`INV-E2E-20260730-ub47vts0`

Evidence folder:

`writable/inventory_request_workflow_live_test_INV-E2E-20260730-ub47vts0/`

## 3. Item, warehouse and request quantity

| Field | Result |
|------|--------|
| Required item code | `TST-BX-ECO-0001` |
| Resolved item_id | **NOT FOUND** (`COUNT(*) = 0`) |
| Stock UOM / warehouse / location / balance | Not resolvable |
| Request quantity | 60 PCS — **not created** |

Exact SQL check:

```sql
SELECT COUNT(*) FROM inventory_db.inventory_items WHERE item_code='TST-BX-ECO-0001';
-- result: 0
```

Closest existing seeded `TST%` items (examples only — **not used**):

| id | item_code | item_name |
|----|-----------|-----------|
| 26 | TST-ITM-0001 | Eco-Red Cream Paper + Cream Velvet - SMALL Rings Box |
| 27 | TST-ITM-0002 | Eco-Red Cream Paper + Cream Velvet - SMALL Tops Box |
| … | TST-ITM-0003 … | … |

Per safety rule: *If it does not exist, stop and report the issue. Do not silently create a different item.*

## 4. Every workflow step and result

| Step | Result |
|------|--------|
| Environment confirmation | PASS |
| Brand / user confirmation | PASS |
| Resolve `TST-BX-ECO-0001` | **FAIL — missing** |
| Pre-test snapshot write | PASS (global brand counts + abort metadata) |
| Controlled stock setup | SKIPPED |
| Create / submit / approve request | SKIPPED |
| Supply plan | SKIPPED |
| Reservation | SKIPPED |
| Outbound / pick / pack / stock-out | SKIPPED |
| Gate-out / POD / completion | SKIPPED |
| Foreign-scope check | SKIPPED |
| Duplicate stock-out retry | SKIPPED |
| Cleanup of test records | N/A — zero created |

## 5–8. Stock / voucher / ledger

Not applicable — no stock setup and no workflow stock-out.

## 9. Duplicate stock-out retry result

Not executed.

## 10. Delivery and request-completion result

Not executed.

## 11. Foreign-request protection result

Not executed in this run (blocked by missing item prerequisite). Prior regression CLI already covered scope guards separately under `writable/inventory_request_workflow_regression_20260730/`.

## 12. Cleanup actions executed

- Manifest status: `ABORTED_BEFORE_CREATE`
- Created records: **0**
- `cleanup_test.php INV-E2E-20260730-ub47vts0` → no-op success
- No DELETE / TRUNCATE / FK disable / AI reset performed

## 13. Post-cleanup balance comparison

No item balance to compare. Brand-level table counts at abort time (also written to `PRE_TEST_SNAPSHOT.json` / `POST_CLEANUP_SNAPSHOT.json`):

| table | pre-test | after-test-before-cleanup | post-cleanup | difference |
|-------|----------|---------------------------|--------------|------------|
| erp_requests (brand 1, not deleted) | 128 | 128 | 128 | 0 |
| inventory_request_supply_plans | 3 | 3 | 3 | 0 |
| inventory_reservations | 8 | 8 | 8 | 0 |
| inventory_outbound_dispatches | 1 | 1 | 1 | 0 |
| inventory_stock_vouchers | 98 | 98 | 98 | 0 |
| inventory_stock_voucher_items | 105 | 105 | 105 | 0 |
| inventory_stock_ledger | 111 | 111 | 111 | 0 |
| inventory_outbound_reservation_allocations | 0 | 0 | 0 | 0 |
| inventory_outbound_packages | 0 | 0 | 0 | 0 |

## 14. Exact remaining test-record count

**0**

## 15. PASS or FAIL

**FAIL** — prerequisite Item Master `TST-BX-ECO-0001` missing; workflow not run.

## 16. Limitation / manual intervention required

1. Seed or confirm Item Master with code **exactly** `TST-BX-ECO-0001` (brand_id=1), including UOM and an active stock balance warehouse/location.
2. Re-authorize the live E2E run (same script pattern under a new `INV-E2E-…` run ID).
3. If you instead want the test to use an existing code such as `TST-ITM-0001`, reply with explicit authorization of that substitute code — this run will not silently switch items.

### Scripts created

- `run_live_test.php` (aborts with exit 2)
- `cleanup_test.php` (run-ID gated no-op)
- `verify_cleanup.php`
- `PRE_TEST_SNAPSHOT.json`
- `TEST_MANIFEST.json`
- `POST_CLEANUP_SNAPSHOT.json`
- `LIVE_TEST_REPORT.md` (this file)

### Static checks

- `php -l` on `run_live_test.php`, `cleanup_test.php`, `verify_cleanup.php`: **PASS**
- `run_live_test.php` exit code: **2** (explicit abort)
- `cleanup_test.php` with correct run ID: **PASS** (no-op)
- `cleanup_test.php` with wrong run ID: **rejected** (exit 1)
