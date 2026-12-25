# REMAINING_GAPS.md

1. **Manufacturing consumer missing** — MIR `inventory.manufacturing_requirement.requested` can be emitted; no module consumes it; Scenarios 2/3/5 blocked for full close-loop.
2. **Finished-goods receipt from manufacturing** — no Inventory-supported completion callback found.
3. **Purchase Returns not in Logistics sidebar** — page+API exist.
4. **Legacy draft BOM `BOM-FG-MOTOR-001`** — unapproved / wrong components; keep until intentionally fixed (not deleted).
5. **Inflated Smart Plug balances** — ambiguous; left untouched.
6. **Inbound multi-line stock-in / PRN dispatch** — not single multi-item transaction (idempotent retry mitigates).
7. **InventorySettingsModel → factor_db2 / test SQLite** — settings lookup fragile under CLI test bootstrap (opening seed used mysqli mirror posting).
8. **Dual stock paths** — legacy check/reserve/issue vs supply-plan.
9. **Browser UI screenshots** — not captured this pass.
10. **Scenarios 1,3,6,9,10** — not executed yet (seed ready).
11. **Phase1 cleanup** — dry-run done; destructive script not committed.
12. **Referenced missing patch file** `Inventory/DB/patches/2026_07_29_bom_master_phase1_v1.sql` — tables already exist live.

## Exact next recommended action

1. mysqldump `inventory_db`, `erp_db`, `procurement_db`, `finance_db`.  
2. Review dry-run → optionally COMMIT `CLEANUP_CONFIRMED_LEGACY_DATA.sql` (phase1 only).  
3. Re-run seed if needed (idempotent).  
4. Execute Scenario 1 end-to-end via Request Center UI or API; record DB proofs in `E2E_TEST_RESULTS.md`.  
5. Add Purchase Returns sidebar link (small safe UI fix).  
6. Plan Manufacturing MIR consumer with Manufacturing team — do not fake APIs.
