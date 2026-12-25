# Dashboard

**Menu:** Dashboard  
**Permission:** `inventory.dashboard.view`  
**Title:** Inventory Dashboard

Logistics-only, gate-only, and recovery-only users do not get this page. They land on Challans, Gate Verification, or Damage & Recovery.

## What the subtitle tells you

The welcome line is the same shape for everyone who can open the dashboard. The subtitle follows the role:

- Warehouse Manager: “Masters, planning, stock, and reports for this branch.”
- Operator: “Floor work for receiving, issues, and stock movement.”
- Planner: stock and requests, with planning changes left to the manager.

## If you can see stock

Admin, Warehouse Manager, Operator, Viewer, and Planner can see stock. The page then shows four KPI cards:

- **Total Products** — items with stock on hand
- **Inventory Value** — across the warehouses in scope
- **Low-Stock Items** — and how many are out of stock
- **Pending Actions**

Pending Actions is not the same queue for every role.

- A person who can approve requests, adjustments, or transfers sees “Approvals and reviews”: pending stock vouchers plus pending inventory requests.
- An operator sees “Open work on this branch”: open requests, plus physical-count sessions still in draft or in progress.

Header buttons appear only when you can use them:

| Button | Opens | Who |
|---|---|---|
| Add Product | Item Masters | Admin and Warehouse Manager |
| Receive Stock | Stock In | Anyone with stock-in, including Operator |
| Issue Stock | Stock Out | Anyone with stock-out, including Operator |
| View Reports | Stock Summary | Admin and Warehouse Manager |
| Refresh | Reloads the dashboard | Everyone on the page |

Panels:

- **Inventory Performance** for the last 7, 30, or 90 days. Legend: Stock In, Stock Out, Closing Stock.
- **Stock Health:** In Stock, Low Stock, Out of Stock.
- **Recent Activity:** date, reference, type, item, quantity, warehouse or location, and user. **View all** opens the Stock Ledger.
- **Category Distribution.** **View all** opens Item Masters if you maintain masters, otherwise Current Stock.

The side card is **Quick Reports** for people with report access (Current Stock, Stock Movement, Low Stock, and Inventory Valuation when you have the valuation permission). Operators see **Your Work** instead: Inwards, Outwards, Current Stock, and Codes & Labels.

## If you cannot see stock

Requester does not open the dashboard. A user who can open the dashboard but cannot view stock gets request cards: My Requests, Open Requests, Pending Review, Urgent Requests. Recent Activity then follows requests, and **View all** opens Requests.

## How to use it

1. Start here.
2. If Pending Actions is an approval count, open Inwards review, Outwards review, or Requests before you post anything new.
3. If you are an operator, use Your Work. Claim a task. Do not post a second Stock In for goods that are already in the receiving queue.
4. Low-stock on the dashboard is a signal. The reorder rule and the purchase suggestion live under Planning / Reorder, and only a manager or admin maintains them.
