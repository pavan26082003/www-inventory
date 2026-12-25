# WORKFLOW STATUS MATRIX — Inventory E2E

Audit date: 2026-07-29 | Code + live DB (`inventory_db` / `erp_db` / `procurement_db` / `finance_db`)

Legend: **OK** Working correctly · **LIM** Working with limitations · **BRK** Broken · **MIS** Missing · **DUP** Duplicate · **UI** UI-only · **DAT** Schema/data · **UNS** Unsafe data behaviour

| # | Stage | Route / Page | Controller | Model / Service | Tables | Status / qty notes | Classification | Notes |
|---|-------|--------------|------------|-----------------|--------|--------------------|----------------|-------|
| 1 | Item Master CRUD | `masters/*`, Item Masters workspace | `InventoryMastersApiController` | `InventoryMastersModel`, `InventoryItemMasterModel` | `inventory_items` + attrs/templates/families/UOMs | active/inactive | OK | Roles + supply_policy enforced |
| 2 | Categories / templates / attributes / families | Masters pages | Masters API | Item master models | `inventory_categories`, templates, attributes, families | — | OK | v2 patch applied |
| 3 | Supply policy evaluation | Request Center + supply plan | Requests API | `InventoryItemMasterPolicy`, SupplyPlanning | items | buy/make/make_or_buy | OK | FG make_or_buy supported |
| 4 | BOM header | Production BOMs | BOM API | `InventoryBomModel` | `inventory_boms` | active | LIM | Live FG motor BOM active but unusable |
| 5 | BOM version approve | BOMs | BOM API | BomModel | `inventory_bom_versions` | draft→approved | BRK | Live version stays **draft**; no `current_approved_version_id` |
| 6 | BOM lines | BOMs | BOM API | BomModel | `inventory_bom_version_lines` | component/packaging | DAT | Live lines wrong components |
| 7 | Create inventory request | `/inventory/requests` | `InventoryRequestsApiController::create` | `InventoryRequestsModel::createRequest` | `erp_requests`, `erp_request_items` | draft/submitted | OK | Preserve payload format |
| 8 | Approve request | requests/status | RequestsApi | `updateRequestStatus` | erp_requests | approved | OK | |
| 9 | Legacy stock check | requests/check-stock | RequestsApi | `checkStock` | request items + balances | shortage/available | DUP | Parallel to supply plan |
| 10 | Legacy reserve | requests/reserve-stock | RequestsApi | `reserveStock` | reservations + balances | reserved | DUP | |
| 11 | Supply plan generate | supply-plan/{id}/generate | RequestsApi | `generatePlan` | `inventory_request_supply_plans*` | ready/blocked | OK | Needs approved BOM for MFG |
| 12 | Supply plan reserve FG | supply-plan/{id}/reserve | RequestsApi | `reserveFinishedStock` | reservations | reserved | OK | |
| 13 | BOM explode | (inside generate) | — | `explodeBom` | bom tables + balances | shortage components | OK | Depth≤8 |
| 14 | Manufacturing MIR | supply-plan/{id}/manufacturing | RequestsApi | `createManufacturingHandoffs` | `erp_module_integration_requests` | pending | MIS | Emitter only; 0 live manufacturing MIRs; no consumer |
| 15 | Procurement shortage child | supply-plan/{id}/procurement | RequestsApi | `createProcurementShortageRequest` | erp_requests + MIR | sent_to_procurement | OK | Idempotent per plan |
| 16 | Direct purchase request | create purchase_request | RequestsApi | createRequest + MIR | erp_requests + MIR | sent_to_procurement | OK | Scenario 6 |
| 17 | PO vendor accept → inbound | MIR consumer | Logistics | `createExpectedInboundFromPurchaseOrder` | `inventory_inbound_deliveries` | expected | OK | Phase1 45/45 |
| 18 | Gate-in | inbound gate-pass | LogisticsApi | `createInboundGatePass` | gate_passes + inbound | arrived | OK | |
| 19 | Save receiving lines | receiving-lines | LogisticsApi | `saveInboundReceivingLines` | `inventory_inbound_receiving_lines` | checking | OK | Preserve recent validation |
| 20 | Post stock-in accepted | post-stock | LogisticsApi | `postStockInFromInbound` | vouchers/balances/ledger | received | LIM/UNS | Per-line txn; quarantine for reject/damage |
| 21 | PO receipt MIR writeback | (auto) | Logistics | `emitInventoryPurchaseOrderReceiptUpdatedMIR` | MIR + proc PO fields | partial/full | OK | When consumers on |
| 22 | Raise PRN | purchase-return | LogisticsApi | `createPurchaseReturnFromInbound` | erp_requests + proc returns | submitted | OK | |
| 23 | PRN dispatch (physical) | purchase-returns/dispatch | LogisticsApi | `postPurchaseReturnDispatch` | quarantine stock_out | dispatched | LIM/UNS | Per-line txn |
| 24 | Replacement inbound | (Procurement/Inventory) | Logistics | `createReplacementInboundFromPrn` | inbound `prn_replacement` | expected→received | OK | |
| 25 | Replacement received MIR | (stock-in) | Logistics | `emitInventoryReplacementReceivedMIR` | MIR | completed | OK | Live completed=8 |
| 26 | Refund / credit note status | PRN workspace | Logistics | workspace KPIs | proc financial fields | refund_pending / credit_note_pending | LIM | Inventory display only; Finance may defer |
| 27 | Create outbound from request | supply-plan/{id}/outbound | RequestsApi | `createOutboundFromRequest` → OutboundOps | `inventory_outbound_dispatches` + lines | draft | OK | Requires reservation |
| 28 | Pick / pack | outbound APIs | LogisticsApi → OutboundOps | `updateLineProgress` | lines | picking→packed | OK | Transactional |
| 29 | Partial stock-out | outbound stock-out | OutboundOps | `postStockOut` | vouchers; consume reservation | stock_issued | OK | Transactional |
| 30 | Gate-out | gate-pass / outbound | Logistics + OutboundOps | gate pass + stage | gate_passes | gate_out/in_transit | OK | Gate alone does not move stock |
| 31 | POD / delivered | outbound/pod | OutboundOps | `saveDeliveryProof` | delivery_proofs | delivered | OK | |
| 32 | Delivery exception + return WH | outbound exception/return | OutboundOps | report/createReturn/receiveReturn | exceptions, returns | returned | LIM | Exception report not fully transactional |
| 33 | Stock transfer | stock-control/stock-transfer | StockControlApi | StockControlModel | vouchers transfer | — | OK | Supported; Scenario 10 |
| 34 | Live Tracking | live-tracking page | — | uses outbound list API | — | status UI | UI | Sidebar visible; no GPS; no inbound mix |
| 35 | Purchase Returns nav | — | — | — | — | — | UI | Page+API exist; **sidebar link missing** |
| 36 | Settings DB connection | settings | SettingsApi | `InventorySettingsModel` | inventory_settings? | — | DAT | Uses `factor_db2` default connection |

## Scenario readiness (pre-seed)

| Scenario | Ready to execute? | Blocker |
|----------|-------------------|---------|
| 1 Fully available FG | Partial | Need known FG stock + approved request path; Smart Plug FG has stock |
| 2 Partial + MFG | No | Approved BOM missing; MFG consumer missing |
| 3 Component shortages | No | Approved nested BOM missing |
| 4 Procurement→inbound | Yes (existing) | Phase1 already proved; reuse carefully |
| 5 MFG completion | No | Consumer + FG receipt missing |
| 6 Buy replenishment | Yes | Code path OK |
| 7 Inbound exception + replacement | Yes | Code path OK; avoid clobbering real POs |
| 8 Refund/credit note | LIM | Finance may be deferred |
| 9 Outbound failure/return | Code OK | Needs outbound fixture |
| 10 Stock transfer | Code OK | Needs two warehouses |

## Preserve list (do not regress)

- Cross-module request + MIR formats  
- Inbound receiving / stock-in / PRN / replacement / PO writeback  
- Item Master v2 architecture  
- Outbound Ops Phase 2 architecture  
- Live Tracking sidebar entry (no GPS in inbound/outbound)
