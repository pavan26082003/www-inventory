# Reports

**Menu:** Reports  
**Who:** Admin and Warehouse Manager  
Operator, requester, viewer, planner, logistics, gate, and recovery do not get this menu with the standard roles.

The first seven reports need `inventory.reports.view`. **Valuation Report** also needs `inventory.reports.valuation`. Admin and Warehouse Manager have both.

Reports read stock. They do not post it. If a number disagrees with the floor, open the Stock Ledger for that item before you adjust.

| Report | Question it answers |
|---|---|
| Stock Summary | What is available, what it is worth, and which items are a reorder risk, inside the branches you may see |
| Stock Ledger Report | Each movement: voucher, in and out, balance after, unit cost, value, and reference |
| Warehouse Stock Report | Stock by warehouse and location: available, reserved, value, reorder status, and last movement |
| Item Movement | For one item in a period: in, out, transfers, adjustments, opening, closing, and which warehouses |
| Low Stock | Low, critical, out of stock, and missing-rule items, with a suggested reorder quantity and purchase value |
| Transfer Report | Warehouse and branch transfers: quantities, approval, dispatch, receive, and value |
| Adjustment Report | Adjustments: quantity before and after, value impact, reason, and approval status |
| Valuation Report | Inventory value by item and warehouse: costing method, value risk, and zero-cost alerts |

## How to choose

- Morning stock check: **Stock Summary**, then **Low Stock** if the summary shows risk.
- “Where is this item sitting?”: **Warehouse Stock Report**.
- “Who changed this balance?”: **Stock Ledger Report** or **Item Movement**.
- “Did that transfer arrive?”: **Transfer Report**.
- “Why did the value jump?”: **Adjustment Report**, then **Valuation Report**.

Low Stock here is the report. The working queue that creates purchase suggestions is Planning / Reorder → Low Stock. Use the report to send a picture. Use Planning to act.

## Valuation

The method (FIFO, weighted average, or standard cost) is chosen in Settings → Valuation. This report applies that method to current balances. Weighted average is the default until someone saves another method.

Zero-cost alerts mean an item has quantity and no usable cost. Fix the standard cost on the item, or the unit cost on the next receipt, before you hand a valuation to Finance. Changing the method after a financial close is a controlled action. The valuation settings page says a production change should be blocked after closing unless it is approved.

## Export and scope

Use each report’s own export or refresh. Branch scope follows the branches your Factor context allows. Switch branch in Settings → Company before you run a report for another site. A report run in the wrong branch looks like missing stock.
