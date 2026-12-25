# Inventory Request → Reservation → Outbound → Delivery — Validation Report

Date: 2026-07-30  
Environment: PHP 7.4.33 / CodeIgniter 4 / MySQL 8 (AMPPS)  
Brand isolation: enforced via `brand_id` on all Inventory Request Center queries

---

## 1. Root-cause summary

1. **Unsafe Inventory scope (historical):** Request Center previously allowed rows via `request_type IN (...)` even when `source_module` / `target_module` pointed at HRMS/Finance, so foreign demand entered Inventory.
2. **Dual reservation paths:** Legacy `checkStock` / `reserveStock` competed with supply-plan reservation; approve could auto-reserve via the legacy path.
3. **Supply-plan APIs lacked ownership checks:** `readErpRequest` only filtered by brand/id, so foreign request IDs could be mutated through supply-plan endpoints.
4. **Purchase returns cluttered demand:** No backend `queue_view`; returns mixed into the default register.
5. **Completion language inconsistent:** Stock-out writeback used generic statuses; delivery completion used `fulfillment_status=completed` instead of `fully_delivered` / `partially_delivered`.

---

## 2. Files changed (project-relative)

| Path | Change |
|------|--------|
| `app/Models/Inventory/InventoryRequestsModel.php` | Safe scope helpers; queue views; filter normalize; supply-plan delegation for check/reserve; Quick Counter gates; handover completion |
| `app/Models/Inventory/InventoryRequestSupplyPlanningModel.php` | Inventory scope on read/getPlan/sync; MIR waiting status without fake completion |
| `app/Models/Inventory/InventoryOutboundOperationsModel.php` | Stock-out → `dispatched`; POD → `fully_delivered` / `partially_delivered` (+ reopen) |
| `app/Models/Inventory/InventoryWorkflowPolicy.php` | `auto_reserve_after_approval` default `false` |
| `API/V1/Inventory/InventoryRequestsApiController.php` | 403 mapping; `queue_view` filters; payload to `issueStock` |
| `app/Views/Inventory/Pages/Requests/requests.php` | Demand / Exceptions / Returns / Archived tabs; manufacturing waiting label; shared list+summary filters |
| `writable/sql/inventory_request_outbound_reservation_link_v1.sql` | Additive idempotent allocation DDL |
| `writable/sql/inventory_request_outbound_reservation_link_v1_rollback.sql` | Rollback guidance |
| `writable/inventory_request_workflow_regression_20260730/run_scope_tests.php` | Regression CLI |
| `writable/inventory_request_workflow_regression_20260730/RESULTS.json` | Last run results |

---

## 3. SQL patches added

1. `writable/sql/inventory_request_outbound_reservation_link_v1.sql`  
   - Creates `inventory_outbound_reservation_allocations` if missing  
   - Verifies supply-plan companion tables are present  
2. `writable/sql/inventory_request_outbound_reservation_link_v1_rollback.sql`  
   - Documented; DROP left commented for safety  

Applied on this host: companion tables and allocation table all **present**.

---

## 4. Authoritative workflow

```
Approve
→ Check / Plan Supply (generatePlan)
→ Reserve Available Stock (reserveFinishedStock)
→ Create Outbound from unlinked reservations
→ Pick → Pack → Stock-Out (only step that reduces on-hand)
→ Gate-Out → Delivery / POD
→ Original request completes when net_delivered ≥ approved on all lines
```

Request Center owns demand, supply plan, allocation, reservation, and Outbound creation.  
Outbound owns pick/pack/stock voucher/ledger/gate/POD/returns.

Availability remains: `available = on_hand − active_reserved` (reservation does not reduce on-hand).

---

## 5. Legacy paths removed / delegated

| Legacy | Result |
|--------|--------|
| `checkStock` | Delegates to `generatePlan` |
| `reserveStock` | Delegates to `generatePlan` + `reserveFinishedStock` |
| `checkStockLegacy` / `reserveStockLegacy` | Protected only; not used by public API |
| Auto-reserve after approve | Disabled (policy default false; approve returns next_action `generate_supply_plan`) |
| Direct `issue-stock` | API + model require Quick Counter Issue confirmation; blocked for dispatch types |

UI already used supply-plan actions only (Check Supply → Reserve Stock → Create Outbound).

---

## 6. API endpoint changes

| Endpoint | Behaviour |
|----------|-----------|
| `GET .../bootstrap`, `/list`, `/summary` | Accept `queue_view` (`demand` default); normalize `all` |
| `GET/POST` show / status / supply / reserve / outbound / issue | Foreign Inventory-scope failure → **403** with `This request does not belong to Inventory.` |
| `POST .../issue-stock` | Requires `issue_mode=quick_counter_issue`, `handover_confirmed`, `handover_reason`; model re-validates |
| `POST .../check-stock`, `/reserve-stock` | Delegate to supply-plan path |
| `POST .../status` approve | No auto-reserve |

---

## 7. Permission changes

No new permission keys. Existing keys still apply:

- Approve / plan: `inventory.requests.approve`, `inventory.stock.view`
- Reserve / outbound / issue: `inventory.requests.issue` (+ approve where previously required)
- Manufacturing / procurement handoffs: existing send permissions

---

## 8. Database transaction boundaries

| Operation | Boundary |
|-----------|----------|
| Supply-plan reserve | Existing supply-plan transaction + reservation inserts; on-hand unchanged |
| Create Outbound + link allocations | Existing create/link transaction; unique `(brand, dispatch_line, reservation_item)` |
| Outbound stock-out | Atomic: validate allocation + packed qty + stock → voucher → lines → ledger → reduce on-hand → consume reservation → writeback issued qty |
| Outbound cancel before stock-out | Releases allocation rows only; request reservation remains reusable |
| Quick Counter Issue | Single transaction: voucher/ledger/balance + request item/header handover statuses |
| POD writeback | Net delivered recalculation; reopen `closed_at` on partial after return |

---

## 9. Tests executed and results

### Static

- `php -l` on all changed PHP files: **PASS**
- Request Center JS extracted + `node --check`: run after extract (see below)
- SQL patch re-run: **PASS** (tables present)
- Route/permission review: no route removals; issue gated; 403 mapping added

### Regression CLI (`run_scope_tests.php`) — Failed: **0**

| Case | Result |
|------|--------|
| A1 HRMS/Finance general hidden | PASS |
| A2 Finance purchase hidden | PASS |
| A3 target=inventory visible | PASS |
| A4 source=inventory visible | PASS |
| A5 empty+legacy stock_request visible | PASS |
| A6 empty+payroll hidden | PASS |
| A7 foreign findOrFail → clear message | PASS (live foreign row) |
| A8 filter `all` / empty / null | PASS |
| A9 KPI total = list total (demand) | PASS |
| Type whitelist alone with foreign modules | PASS (blocked) |
| Auto-reserve default false | PASS |
| E1/E2/E-extra Quick Counter gates | PASS |
| E4 valid QCI payload accepted by gate | PASS |

### Not executed live (no browser / no stock mutation harness in this pass)

B reservation concurrency, C outbound pick/pack/stock-out retries, D multi-outbound POD aggregation, E4 full stock mutation — require authenticated browser or fixture stock. Code paths reviewed; do not claim live stock-out success.

---

## 10. Remaining limitations

1. Manufacturing MIR has no consumer module — status shows **Waiting for Manufacturing module**; no fake accepted/completed.
2. Concurrent reservation stress not load-tested under parallel HTTP clients.
3. Quick Counter Issue has no Request Center UI button (API-only by design for normal fulfilment).
4. Historical foreign rows already linked in Inventory plans (if any) are not deleted; they are simply no longer visible/mutable via scoped APIs.
5. `fully_delivered` is now written on POD completion; older rows may still show legacy `completed` fulfilment until next delivery writeback.

---

## 11. Installation order

1. Deploy PHP/JS code changes (Inventory Settings → `Inventory_Database`, reservation consume affected-rows fix, Outbound link/stock-out idempotency).
2. Run permanent patches on `inventory_db` in order:
   1. `Inventory/DB/patches/2026_07_30_inventory_request_outbound_reservation_link_v1.sql`
   2. `Inventory/DB/patches/2026_07_30_inventory_outbound_reservation_allocation_idempotency_v2.sql`
3. Confirm Supply Orchestration tables exist (v1 diagnostic SELECT) and unique index `uq_outbound_reservation_item` is present.
4. Clear application cache and PHP OPcache (restart AMPPS PHP/Apache as needed).
5. Hard-refresh Request Center; confirm Demand tab is default and schema banner is hidden when ready.
6. Optionally run:
   - `php writable/inventory_request_workflow_regression_20260730/run_scope_tests.php`
   - `php writable/inventory_defect_fix_regression_20260730/run_regression_abcd.php`

> Note: copies under `writable/sql/` are evidence/local only. Deployment must not depend on `writable/sql`.


---

## 12. Rollback instructions

1. Revert the listed PHP/JS files from VCS.
2. SQL: leave `inventory_outbound_reservation_allocations` in place unless intentionally uninstalling (see rollback SQL comments). Do **not** drop if active Outbound links exist.
3. No erp_db schema changes to reverse.

---

## 13. Manual browser test steps

1. Open Inventory → Request Center → confirm tabs: Demand / Supply Exceptions / Purchase Returns / Archived.
2. Demand queue must not list HRMS/Finance foreign requests.
3. Approve a stock request → Check Supply → Reserve Stock → Create Outbound → open Outbound.
4. Pick/pack/stock-out → confirm request is **not** completed until POD.
5. Complete POD → request `completed` / fulfilment `fully_delivered`.
6. Purchase Returns tab shows PRNs; Demand does not.
7. (API) POST foreign request approve → expect 403 and unchanged row.
8. (API) POST issue-stock without QCI fields → 422; with QCI + reason → allowed only for non-dispatch types.
