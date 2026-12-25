# E2E_TEST_RESULTS.md — E2E-INV-20260729

**Rule honored:** A workflow is marked passed only if executed and DB-verified.

| Scenario | Status | Evidence |
|----------|--------|----------|
| Seed masters/BOM/locations | **PASSED** | `E2E_SEED_MANIFEST.json`; items 14–25; BOMs 2–3 approved; locs 22–25 |
| Seed opening stock | **PASSED** | Vouchers 91–98; balances for E2E items at WH-MAIN |
| S1 Fully available stock | **NOT EXECUTED** | Pending manual/API run after approval |
| S2 Partial + MFG | **BLOCKED** | Manufacturing consumer missing (MIR emit possible) |
| S3 Component shortages | **NOT EXECUTED** | Seed data ready (bearing/packaging shortage) |
| S4 Procurement→inbound | **NOT RE-RUN** | Prior phase1 2026-07-16 log: 45/45 (Smart Plug path) |
| S5 MFG completion | **BLOCKED** | No Manufacturing consumer / FG receipt callback |
| S6 Buy replenishment | **NOT EXECUTED** | |
| S7 Exception + replacement | **NOT RE-RUN** | Prior phase1 verified replacement + MIR |
| S8 Refund/credit note | **NOT RE-RUN** | Prior phase1: Finance deferred / awaiting_finance |
| S9 Outbound failure | **NOT EXECUTED** | |
| S10 Transfer | **NOT EXECUTED** | |

## Seed verification queries (executed)

```sql
SELECT item_code, is_manufacturable, supply_policy FROM inventory_db.inventory_items WHERE item_code LIKE 'E2E-%';
SELECT bom_code, current_approved_version_id, status FROM inventory_db.inventory_boms WHERE bom_code LIKE 'E2E-%';
SELECT v.status, b.bom_code FROM inventory_db.inventory_bom_versions v
 JOIN inventory_db.inventory_boms b ON b.id=v.bom_id WHERE b.bom_code LIKE 'E2E-%';
SELECT i.item_code, b.quantity_on_hand, b.available_quantity
 FROM inventory_db.inventory_stock_balances b
 JOIN inventory_db.inventory_items i ON i.id=b.item_id
 WHERE i.item_code LIKE 'E2E-%';
```

## Cleanup status

- `CLEANUP_DRY_RUN.sql` — **executed (SELECT only)**; candidates listed (16 phase1 inbounds, MOCK-PHASE1 PRNs, MIR 2026-07-16)
- `CLEANUP_CONFIRMED_LEGACY_DATA.sql` — **NOT executed** (ends in ROLLBACK by default; requires backup + explicit COMMIT)

## Code fixes during this audit

None applied to production Inventory workflows (inbound preserved). Seed script only under `writable/inventory_e2e_audit_20260729/`.
