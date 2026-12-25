# COMPLETE AUDIT REPORT — Inventory & Warehouse E2E

**Audit date:** 2026-07-29  
**Batch marker:** `E2E-INV-20260729`  
**Scope:** Live repository + live MySQL (`inventory_db`, `erp_db`, `procurement_db`, `finance_db`)  
**Mode:** Read-only audit (Phase 1). No destructive cleanup executed. No workflow claimed as “passed” without DB-verified execution.

---

## 1. Environment & databases (detected)

| Role | Database | Config source | Credentials (default) |
|------|----------|---------------|------------------------|
| Inventory ops | `inventory_db` | `app/Config/Inventory_Database.php` | root / mysql @ 127.0.0.1 |
| ERP requests / MIR | `erp_db` | `app/Config/ERP_Database.php` | same |
| Procurement PO/PRN | `procurement_db` | `Procurement_Database.php` / Native | same |
| Finance settlements | `finance_db` | `Finance_Database.php` | same |
| CI default | `factor_db2` | `app/Config/Database.php` | same |
| Tracking (optional) | `tracking_db` | `Tracking_Database.php` | present, unused by inbound/outbound |

**No `.env` file** in workspace; runtime uses PHP defaults / `getenv` overrides.

**Live counts (brand Artic Fox / brand_id=1 dominant):**

| Entity | Count |
|--------|------:|
| Brands | 3 |
| Branches | 9 |
| Items | 13 |
| BOMs | 1 (draft version only) |
| Warehouses | 6 |
| Locations | 21 |
| ERP requests | 161 |
| MIR rows | 121 |
| Inbound deliveries | 49 (16 with `INB-20260716-%` phase-1 test pattern) |
| Outbound dispatches | 1 |
| Reservations | 8 |
| Stock vouchers | 90 |
| Stock balances | 19 |
| Supply plans | 2 |

---

## 2. Non-negotiable format preservation (verified present)

| Contract | Status |
|----------|--------|
| `erp_requests` / `erp_request_items` / `erp_request_events` / `erp_request_comments` / `erp_request_module_links` | **Working correctly** — Request Center + Logistics PRN use these |
| `erp_module_integration_requests` (MIR) | **Working correctly** — PO accept, receipt update, replacement received, purchase request |
| Procurement request payload via `createRequest` + `ensureProcurementIntegrationRequest` | **Working correctly** |
| Manufacturing MIR schema `inventory_manufacturing_requirement_v1` | **Working with limitations** — emitter exists; **no Manufacturing consumer found in repo** |
| Inbound receiving / stock-in / PRN / replacement | **Working with limitations** — see §5; recent validation fixes preserved |
| Item Master v2 (roles, supply_policy, templates, families, UOMs) | **Working correctly** |
| Outbound Ops Phase 2 (`InventoryOutboundOperationsModel`) | **Working correctly** (code path); low live volume (1 dispatch) |

---

## 3. End-to-end chain — Item Master → Delivery

### 3.1 Item Master

| Attribute | Evidence |
|-----------|----------|
| Page | `Masters/item-masters.php`, `items.php`, categories/attributes/templates/families/import |
| API | `api/v1/inventory/masters/*` → `InventoryMastersApiController` |
| Model | `InventoryMastersModel`, `InventoryItemMasterModel`, `InventoryItemMasterPolicy` |
| Tables | `inventory_items`, categories, attributes, templates, families, `inventory_item_uoms` |
| Isolation | `brand_id` required |
| Finding | **Working correctly** |

**Live note:** `FG-MOTOR-001` (BLDC Motor Assembly) already exists (id=13) with `make_or_buy`, manufacturable+purchasable. Incomplete related BOM (draft).

### 3.2 Supply policy

| Policy values | `buy`, `make`, `make_or_buy`, `not_applicable` |
| Finding | **Working correctly** — enforced in `InventoryItemMasterPolicy`; Request Center filters stockable items |

### 3.3 Approved BOM

| Tables | `inventory_boms`, `inventory_bom_versions`, `inventory_bom_version_lines` |
| Resolve | `InventoryRequestSupplyPlanningModel::resolveApprovedBom` — requires `status=approved` + effective window |
| Live BOM `BOM-FG-MOTOR-001` | Header **active**, version **draft**, `current_approved_version_id=NULL`, only 2 lines (Copper Wire + Electric Screwdriver) — **not executable** |
| Finding | **Broken** for manufacturing scenarios until an approved version with correct components exists |
| Schema patch referenced | `Inventory/DB/patches/2026_07_29_bom_master_phase1_v1.sql` — **Missing** from repo (runtime tables already exist) |

### 3.4 Inventory request

| Page | Request Center `Pages/Requests/requests.php` |
| API | `api/v1/inventory/requests/*` |
| Model | `InventoryRequestsModel` |
| Statuses | draft → submitted → approved → in_progress / shortage / partially_fulfilled → closed |
| Finding | **Working correctly** |

### 3.5 Finished-goods stock check + reservation

| Dual paths | (A) Legacy `check-stock` / `reserve-stock` / `issue-stock` on request items |
| | (B) Supply plan `generate` / `reserve` on `inventory_request_supply_plans*` |
| Finding | **Working with limitations** — duplicate UX paths; supply-plan is the intended manufacturing orchestration |
| Reservation tables | `inventory_reservations`, `inventory_reservation_items` + balance `reserved_quantity` |

### 3.6 BOM explosion + component shortage

| Method | `explodeBom` (depth ≤ 8, scrap/yield aware) |
| Finding | **Working correctly** in code; blocked in practice by missing approved BOM |

### 3.7 Procurement child request

| Method | `createProcurementShortageRequest` → child `purchase_request` + MIR `inventory.purchase_request.procurement_requested` |
| Payload | Preserves `original_request_context`, item refs; does **not** invent new MIR schema |
| Finding | **Working correctly** |

### 3.8 Procurement PO → Inbound

| Path | MIR `procurement.purchase_order.vendor_accepted` → `createExpectedInboundFromPurchaseOrder` |
| Live | Phase-1 tests 2026-07-16 produced many `INB-20260716-*` rows; 15 completed vendor-accepted MIRs |
| Finding | **Working correctly** (verified historically by phase1 log `45/45 passed`) |

### 3.9 Receiving + stock-in

| Methods | `saveInboundReceivingLines`, `postStockInFromInbound` |
| Accepted | `stock_in` / `reference_type=inbound_delivery` |
| Damaged+rejected | Quarantine location (`QUARANTINE` / auto-create) / `inbound_quarantine` |
| PO writeback | MIR `inventory.purchase_order.receipt_updated` when consumers enabled |
| Finding | **Working with limitations** — multi-line stock-in is **not one atomic transaction** (per-movement txn + idempotent retry) |
| Recent UI validation | Cap vs **ordered qty**; fully accounted rows remain editable — **preserve** |

### 3.10 Manufacturing requirement

| Emitter | `createManufacturingHandoffs` → MIR `inventory.manufacturing_requirement.requested` |
| Live MIR | **Zero** manufacturing requirement MIRs in `erp_module_integration_requests` |
| Consumer | **Missing** — no Manufacturing module consumer located |
| Finding | **Missing** (execution) / **Working correctly** (handoff emit only) |

### 3.11 Finished-goods receipt from manufacturing

| Finding | **Missing** — depends on Manufacturing completion callback; not implemented in Inventory alone |

### 3.12 Outbound → Delivered → request close

| Create from request | `createOutboundFromRequest` (requires reserved stock-ready qty) |
| Ops model | `InventoryOutboundOperationsModel` — pick/pack/stock-out/gate/POD/exception/return |
| ERP writebacks | Issued qty + delivery completion (non-blocking on failure) |
| Finding | **Working correctly** in code; live usage sparse (1 outbound) |
| Close rule | Request closure is operator-driven (`close` status); POD does not auto-close all request types — **Working with limitations** |

---

## 4. Exception chain — PRN / replacement / refund / credit note

```
Receiving (reject/damage)
  → quarantine stock_in
  → Raise PRN (erp_requests purchase_return_request + Procurement)
  → Vendor accept
  → Physical return dispatch (quarantine stock_out)
  → Replacement inbound (reference_type=prn_replacement)
  → Replacement stock-in
  → MIR inventory.replacement.received
  → PRN close (Procurement rules)
```

| Stage | Finding |
|-------|---------|
| Raise PRN from inbound | **Working correctly** |
| Resolutions replacement/refund/credit_note/repair/vendor_review/scrap | **Working correctly** (UI + normalize) |
| Purchase Returns workspace | **Working correctly** (API+view) but **UI-only issue**: **not in Logistics sidebar** |
| Refund/credit-note financial completion | Inventory **displays** `financial_settlement_status`; Finance may be deferred (`awaiting_finance`) — **Working with limitations** (matches phase1 mock finance) |
| Replacement inbound + callback | **Working correctly** (phase1 verified; live MIR completed=8) |
| Inventory must not auto-complete Finance | **Working correctly** |

---

## 5. Finding catalogue (by severity class)

### Working correctly
- Item Master v2 roles / supply_policy / stockable gates  
- Request Center create/approve/status  
- Supply-plan generate/reserve/procurement handoff (code)  
- PO→inbound MIR consumer  
- Outbound pick/pack/stock-out/POD transactions (model-level)  
- Stock control posting service with available = on_hand − reserved  
- Brand isolation on inventory ops tables  
- Cross-module request / MIR formats preserved  

### Working with limitations
- Dual legacy vs supply-plan stock paths  
- Inbound multi-line stock-in / PRN dispatch not multi-item atomic  
- ERP fulfilment writebacks logged, non-blocking  
- Branch filter soft (`branch_id OR NULL`)  
- Finance credit-note/refund may stay `awaiting_finance` without Finance module  
- Request auto-close after full delivery not universal  
- Live Tracking = status board only (no GPS) — intentional for later demo  

### Broken
- `BOM-FG-MOTOR-001` has **no approved version** → manufacturing supply plans for FG-MOTOR-001 will block  
- BOM lines are demo-incorrect (tool + wire, not motor components)  

### Missing
- Manufacturing MIR consumer / production execution / FG receipt callback  
- Referenced BOM patch file path in docs (tables exist anyway)  
- Inventory data seeders (only schema ensure scripts)  
- Purchase Returns nav link  

### Duplicate workflow
- Legacy `check-stock`/`reserve-stock`/`issue-stock` **and** supply-plan reserve/outbound  

### Unsafe data behaviour
- Partial posting risk on multi-line inbound stock-in / PRN dispatch  
- `InventorySettingsModel` connects via CI default DB (`factor_db2`) while naming `inventory_*` tables — **schema/data risk** if settings expected in `inventory_db`  

### UI-only issues
- Purchase Returns missing from sidebar  
- Inbound help text still says “Fully received lines are locked” while rows remain editable  
- Live Tracking Config demo Leaflet file unused by shell  

### Schema/data issues
- Inflated Smart Plug balances (likely repeated phase1/test stock-ins: ITM-00001 on_hand 1467)  
- Many `INB-20260716-*` / PRN replacement inbounds from automated tests  
- Draft BOM left without approval  

---

## 6. Permissions (pattern)

- Nav: `data-permission="inventory.*"` on sidebar buttons  
- API: Inventory base controller + fine-grained masters permissions (`inventory.masters.*`)  
- Finding: **Working with limitations** — exact matrix not exhaustively re-tested in this audit pass  

---

## 7. Recommended next actions (ordered)

1. **Approve backup** of `inventory_db`, `erp_db`, `procurement_db`, `finance_db`.  
2. Run `CLEANUP_DRY_RUN.sql` → review candidate report.  
3. Only then run `CLEANUP_CONFIRMED_LEGACY_DATA.sql` (phase-1 test inbounds/PRNs — not brands/users).  
4. Run `E2E_TEST_DATA_SEED.php` with marker `E2E-INV-20260729` (creates masters/BOM/opening via posting APIs).  
5. Execute scenarios 1–10 per `E2E_TEST_SCENARIOS.md`; record results in `E2E_TEST_RESULTS.md` with DB proofs.  
6. Implement or stub Manufacturing consumer **only** after MIR contract review — do not fake APIs.  
7. Add Purchase Returns to Logistics sidebar (small UI fix).  

---

## 8. Files inspected (primary)

- `app/Config/Inventory_Database.php`, `ERP_Database.php`, `Database.php`, `Inventory_Routes.php`  
- `API/V1/Inventory/Inventory*ApiController.php`  
- `app/Models/Inventory/InventoryRequestsModel.php`, `InventoryRequestSupplyPlanningModel.php`, `InventoryLogisticsModel.php`, `InventoryOutboundOperationsModel.php`, `InventoryStockControlModel.php`, `InventoryItemMaster*`  
- `app/Views/Inventory/Pages/**` + `index.php`  
- Live MySQL as listed above  
- `writable/logs/phase1_inventory_procurement_integration_test_20260716_104626.md`
