# E2E_TEST_SCENARIOS.md — E2E-INV-20260729

Brand: Artic Fox (`brand_id=1`) · Branch preference: Manufacturing Unit (`branch_id=2`) · Warehouse: `WH-MAIN`

Seed prerequisite:
```
php writable/inventory_e2e_audit_20260729/E2E_TEST_DATA_SEED.php
```
Manifest: `E2E_SEED_MANIFEST.json`

Preserve: do not change MIR / erp_requests formats; do not refactor inbound.

---

## SCENARIO 1 — Fully available finished stock

**Request:** `E2E-FG-BLDC` qty **3** (opening stock = 5)  
**Steps:** Create material/stock request → Approve → Supply plan generate → Reserve → Create outbound → Pick → Pack → Stock-out → Gate-out → POD delivered → Close request  
**Expect:** No manufacturing MIR; no procurement child; reservation then consumption; request closes only after delivery  

## SCENARIO 2 — Partial FG + manufacturing shortage

**Request:** `E2E-FG-BLDC` qty **12** (available 5)  
**Expect:** Reserve 5; production_qty=7; Manufacturing MIR emitted with schema `inventory_manufacturing_requirement_v1`; approved BOM `E2E-BOM-BLDC`; outbound allowed for 5 only; request remains open  

## SCENARIO 3 — Manufacturing with component shortages

**Expect:** Nested explode includes `E2E-SF-MCA` BOM; bearing (0) and packaging (0) create procure actions; child purchase_request with category `manufacturing_component_shortage`  

## SCENARIO 4 — Procurement to inbound

Process shortage child through existing Procurement → PO → vendor accept MIR → inbound → gate-in → receive → stock-in → receipt MIR  

## SCENARIO 5 — Manufacturing completion

**Blocked** until Manufacturing consumer exists. Validate MIR payload only; do not fake completion APIs.

## SCENARIO 6 — Buy replenishment

Request purchasable component e.g. `E2E-RM-PCB` as `purchase_request` → Procurement → inbound → stock-in → completion rule per request type  

## SCENARIO 7 — Inbound exception + replacement

On a test PO inbound: accept partial, damage/reject rest → stock-in + quarantine → Raise PRN (replacement) → vendor accept → dispatch return → replacement inbound → stock-in → `inventory.replacement.received` → close PRN  

## SCENARIO 8 — Refund / credit note

Separate PRN with resolution refund or credit_note; Inventory shows financial status only; must not mark Finance completed  

## SCENARIO 9 — Outbound delivery failure

Dispatch → gate-out → exception → return to warehouse → restock / quarantine  

## SCENARIO 10 — Stock transfer

`stock-control/stock-transfer` WH-MAIN → WH-BRANCH; verify source out + destination in; no duplicate qty  

---

## UI checks (Phase 6 checklist)

For each page (Item Masters, BOMs, Request Center, Inbound, Outbound, Gate Pass, POD, Live Tracking sidebar): Outfit, accent `#3742FA`, light/dark, radius 5–8px, no page horizontal scroll, drawer header/footer fixed, filters without full reload where designed, Live Tracking separate (no GPS in inbound/outbound).
