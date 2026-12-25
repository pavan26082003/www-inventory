# Stock Control

**Menu:** Stock Control  
Operator and Warehouse Manager both see the whole group. Viewer sees the read-only pages only. Requester, logistics, gate, and recovery do not see it.

| Screen | Permission | What you do |
|---|---|---|
| Overview | `inventory.stock.view` | Read health and recent movement |
| Stock In | `inventory.stock.stock_in` | Post a receipt voucher immediately |
| Stock Out | `inventory.stock.stock_out` | Post an issue voucher immediately |
| Current Stock | `inventory.stock.view` | Read balances |
| Stock Ledger | `inventory.stock.view` | Read every movement |
| Stock Audit | `inventory.stock.count` to count, `inventory.stock.approve_adjustment` to post |

On-hand is the quantity on the balance. Available is on-hand minus reserved. A stock-in to a quarantine location keeps available at zero. Current Stock states the rule: **On-hand − Reserved = Available**.

## Overview

“Real-time stock position, inventory health, and recent movement activity across your warehouses.”

Range: last 7, 30, or 90 days. **Refresh**.

Cards: Total Stock (on hand), Items in Stock, Low Stock Items, Out of Stock Items, then Available (“pickable”), Quarantine, Under repair, Awaiting QC.

Stock Health: Healthy, Low, Out of Stock. Alerts open Current Stock. Shortcuts: Stock In, Stock Out, Current Stock, Stock Ledger.

Transfer and adjustment are not on this page.

## Stock In

The voucher starts as **Draft**. Set reason, warehouse, date, reference, and notes. **Add item**, then **Post Stock In**.

Reasons: Opening Stock, Purchase / Received Stock, Production Receipt, Return, Manual Stock In, Other.

Each line: item, destination location, quantity, unit, tracking (quantity), and unit cost.

Posting is immediate. The toast is “Stock movement posted.” On-hand at that location increases. The ledger label is Stock In, or Opening when the reason is opening stock.

Use this when the goods are not going through the Inwards queue. If a receipt is already in Inwards, wait for **Confirm Receipt & Post Stock**. A second Stock In double-counts.

## Stock Out

Same shape. **Post Stock Out**.

Reasons: Internal Issue, Request Fulfillment, Production Issue, Sales Issue, Damage / Consumption, Manual Stock Out, Other.

Each line shows available quantity and the location you issue from. You cannot issue more than available at that location.

On-hand decreases. Reserved quantity is not reduced unless this issue is fulfilling an outward pick, in which case that pick’s reservation is released.

Prefer Outwards when the goods must be picked and confirmed. Stock Out is the direct voucher.

## Current Stock

**Refresh** and **Export**. This is a read-only view. The page tells you to use Stock In or Stock Out to change inventory.

Cards: Total On-hand, Available Stock (“ready to issue”), Reserved Stock (“held for requests”), Low / Critical.

Status filter: Healthy, Low, Critical.

| Status | Meaning |
|---|---|
| Healthy | Available is above the reorder point |
| Low | Available is at or under the reorder level and above half of it |
| Critical | Available is zero, or at or under half the reorder level |

Columns: item and SKU, category and unit, warehouse, location, tracking, on-hand, reserved, available, status. A row opens the balance and can jump to the ledger.

## Stock Ledger

**Refresh** and **Export**. “Read-only history of every stock change.”

Cards: Total Movements, Stock In Qty, Stock Out Qty, Adjustments (“count and correction rows”).

Filters: search, movement type, warehouse, and this branch or all branches you are allowed to see.

Types: Opening, Stock In, Stock Out, Transfer In, Transfer Out, Adjustment In, Adjustment Out, Reservation, Reservation Release, Physical Count.

Columns: reference, date and time, item, movement, stock in, stock out, balance, warehouse and location, user, details. The drawer shows posting id, reason, and before / movement / after.

When a balance looks wrong, start here. The last physical count, stock in, or stock out explains the number. Do not “fix” it with another Stock In until you know which posting is missing.

## Stock Audit

“Count all physical units, including damaged units. Pause picking affected stock until the manager posts the damage transfer.”

Who does what is fixed:

- The person who can **post** (`inventory.stock.approve_adjustment`, the manager and admin) sees **Post Counts & Damage** and **Cancel Audit**. They do not also get the count buttons.
- The person who can **count** and cannot post (the operator) sees **Save Counts** and **Submit for Review**.

Steps:

1. **Open Audit**. Choose warehouse, date, and notes. Opening freezes on-hand for every stock-holding location in that warehouse. Status becomes **counting**. Only one counting or review audit can be open for that warehouse.
2. On each line record system quantity, physical total, and damaged quantity (a subset of the physical total). Results: **Not counted**, **Match**, **Short**, **Excess**, **Posted**. A match does not change stock. Damaged quantity must be between zero and the physical total, and you confirm the goods are in quarantine before save.
3. **Submit for Review** only while status is counting, and only after every line is counted. Status becomes **review**.
4. **Post Counts & Damage** only from review. Short and excess lines set on-hand to the counted quantity (ledger type Physical Count). A match with damage does not change the count variance. The damaged subset is moved into quarantine through a damage case. Posted lines are not counted again.
5. **Cancel Audit** is hidden once the audit is posted or cancelled. Cancel is blocked if damaged goods were already segregated.

Session statuses: **counting**, **review**, **posted**, **cancelled**.

While an audit damage hold is on a balance, later movements on that balance are blocked. Finish or cancel the audit before you pick from those locations.

## Transfer and adjustment

These are real pages and they are not in the sidebar. Operator and manager have the permissions, so a direct address can open them. They are not linked from Overview.

**Stock Transfer** — **Post Transfer**. “Posted transfers update source and destination balances.” The chip is **Posted**. A quick transfer stays inside one branch, refuses the same warehouse and location, and refuses batch or serial items. It posts immediately as approved. There is no Approve button on the page. On-hand falls at the source and rises at the destination by the same quantity.

**Stock Adjustment** — starts as **Draft**. Type **Decrease** or **Increase**. Reasons: Damage, Shortage, Excess found, Re-count gain, Theft / Lost, Obsolete, QC Rejection, Other. **Validate**, then **Post Adjustment**. It posts directly to the balance and the ledger. A file drop on the evidence line is not a working upload. Decrease cannot exceed available. It posts as approved.

Use Stock Audit for a full count. Use adjustment only for a known correction after the ledger has been read. Approval rules in Settings can still block a post before any balance changes, with “Manager approval is required before stock is posted,” when enforcement is on and a rule matches (a negative adjustment, a value over a threshold, or an inter-branch transfer). The quick transfer screen does not send an inter-branch transfer. Branch-to-branch movement is not this quick transfer.

The older **Physical Stock Count** page is also not in the menu. Use Stock Audit.
