# Procurement to Inventory Putaway UAT Report

Run: `PI-UAT-04E15AAF`  
Date: 2026-07-31  
Scope: Procurement PO -> Inventory expected lines -> gate-in -> receipt wave -> item-master storage rules -> putaway -> stock voucher/ledger/balance

## Safety and isolation

- The test ran against disposable clones named `procurement_inventory_putaway_test_20260731_161553` and `inventory_procurement_putaway_test_20260731_161553`.
- Live Procurement and live Inventory data were read only.
- Live invariants stayed unchanged: 13 Procurement POs, 21 PO lines, 691 Inventory vouchers, 784 ledger rows, and 61,796 total on-hand units.

## Result

- 16 checks passed.
- 0 execution checks failed.
- 1 existing-data integration gap was confirmed.
- The 21 existing Procurement PO lines have 0 matches to an Inventory Item Master by item code, SKU, or exact item name. These live POs therefore cannot be received by the authoritative inbound workflow until their items are mapped.

## Successful workflow evidence

The test created clone-only PO `PI-UAT-04E15AAF-PO` with three lines using active, stockable, untracked Item Masters. All lines retained their Procurement source-line IDs, mapped Item Master IDs, codes, and ordered quantities.

| Item Master | Received | Storage rule | Final storage |
|---|---:|---|---|
| `PKG-BAG-ESD-001` Anti-Static Bag | 30 | Bin only | 18 in `BIN-01`, 12 in `BIN-02` |
| `PKG-CTN-CORR-001` Corrugated Shipping Carton | 12 | Pallet position only | 12 in `PALLET-01` |
| `CMP-PSU-12V2A-001` 12 V 2 A Power Supply | 6 | Floor position only | 6 in `FLOOR-01` |

The workflow also proved:

- A pallet destination was rejected for the bin-only bag item.
- Gate-in changed the inbound from expected to arrived.
- One receipt event preserved all three source lines and accepted 48 total units.
- Retrying the same receipt idempotency key created no duplicate receipt.
- One putaway task generated three task lines and four allocations.
- Retrying a confirmed allocation reused the original voucher.
- Four official stock-in vouchers, ledger entries, and destination balances reconciled to 48 units with zero mismatches.
- The final inbound, putaway task, and putaway status all completed successfully.

## Defect found and corrected

The first run inserted all three expected mappings but the inbound reader returned no lines. The cause was a schema mismatch: the workflow queried `inventory_units.unit_code`, while the installed Item Master schema uses `inventory_units.unit_short_name`.

The Inventory inbound and item-search queries now select `unit_short_name AS unit_code`. A regression check was added, and the static suite passes 21/21.

## Remaining limits

- Existing Procurement item references still need to be aligned with Inventory Item Master codes or an explicit mapping process must be introduced.
- This successful receipt used untracked items. Batch- and serial-tracked receiving remains intentionally blocked by the current module until authoritative batch/serial IDs can be carried through vouchers, ledger, and balances.
- The local CLI uses PHP 8.2.31 and emits a framework deprecation from `system/HTTP/RequestTrait.php`; it did not affect the workflow result and is outside the Inventory module change.
