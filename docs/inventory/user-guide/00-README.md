# Inventory user guide

This guide describes how people work in the live Inventory and Warehouse module: what each screen is for, which role does the work, and how stock actually moves.

It was written from the current Inventory screens, roles, and workflows on 8 December 2026. Menu names match the sidebar. If a screen is missing, your role does not include that permission. An Inventory Admin assigns roles under **Users & Access**.

## How to read this set

Start with [Getting started and roles](01-getting-started-and-roles.md). Then open the guide for the work you do.

| Guide | Who it is for |
|---|---|
| [Getting started and roles](01-getting-started-and-roles.md) | Everyone. The shell and what each role is responsible for. |
| [Dashboard](02-dashboard.md) | Operators, managers, and anyone who opens the home page. |
| [Item Masters](03-item-masters.md) | Admins and warehouse managers who maintain the catalogue. |
| [Warehouse Masters](04-warehouse-masters.md) | Admins and warehouse managers who set up warehouses and locations. |
| [BOM Masters](05-bom-masters.md) | People who maintain production and packaging recipes. |
| [Codes and labels](06-codes-and-labels.md) | Anyone who assigns, prints, or scans a barcode or QR code. |
| [Inwards](07-inwards.md) | Operators who receive goods, and managers who confirm the receipt. |
| [Stock Control](08-stock-control.md) | Floor and office users who look at stock, post stock in or out, and count. |
| [Planning and reorder](09-planning-and-reorder.md) | Warehouse managers who set reorder rules and send purchase suggestions. |
| [Requests](10-requests.md) | Requesters, approvers, and the people who fulfill demand. |
| [Outwards](11-outwards.md) | Operators who pick, and managers who confirm the issue. |
| [Logistics](12-logistics.md) | Coordinators who prepare documents, gate staff who release goods, and managers who approve. |
| [Damage and recovery](13-damage-and-recovery.md) | Recovery operators, QC, and the manager who releases or writes off stock. |
| [Reports](14-reports.md) | Managers and admins who read stock, movement, and value. |
| [Users and access](15-users-and-access.md) | Admins who add people and assign roles. |
| [Settings](16-settings.md) | Company context, numbering, approvals, valuation, and your profile. |

## How access works

Inventory does not show a screen because of a job title in HR. The sidebar checks Inventory permissions on the signed-in person.

- Identity comes from Factor. Inventory does not rename the company or create branches.
- The ten roles you can assign are Admin, Warehouse Manager, Operator, Recovery Operator, QC Inspector, Logistics Coordinator, Gate Verifier, Planner, Viewer, and Requester.
- A role stores a fixed permission set. The Roles screen shows what is included. It does not let you tick extra permissions the module will ignore.
- Some menus need a situation as well as a permission. A logistics-only user lands on Challans. A gate-only user lands on Gate Verification. A recovery-only user sees Damage & Recovery and My Profile.

## What is not in the sidebar

These pages exist as routes and are not menu items:

- **Stock Transfer** and **Stock Adjustment** post immediately if you open them by address. Day-to-day movement for most people is Stock In, Stock Out, Inwards, and Outwards.
- **Opening Stock** is a masters page, not a warehouse tab. Item import can also post an opening quantity.
- **Physical Stock Count** is the older count screen. The live count is **Stock Audit**.
- Attributes, item templates, product families, batches, serial numbers, RFID tags, and item locator bookmarks are redirected. Codes & Labels is barcode and QR for finished goods.

## A normal day, by role

**Requester.** Open Requests, add the items you need, and submit. Follow the request under My Requests. You do not receive or pick.

**Operator.** Open Inwards and claim a receipt, or open Outwards and claim a pick. Record quantities and submit for review. Use Stock In or Stock Out only when the manager expects a direct movement. Count on Stock Audit when a session is open, then submit it. You do not confirm stock posting.

**Warehouse Manager.** Keep items, warehouses, and reorder rules current. Assign receiving and picking, approve the work, and confirm the receipt or the issue. Post a stock audit after the count is complete. Read reports and send purchase suggestions.

**Logistics Coordinator.** Prepare the challan and gate pass from an approved outward, and record a return of good quantity. You do not approve the pass or confirm that the goods left.

**Gate Verifier.** Open Gate Verification, check the person, vehicle, and quantities on an approved pass, and confirm the exit. That confirmation is what posts the stock for an external issue.

**Recovery Operator.** Claim an authorized repair, do the work, and submit the result. You do not approve the release or write stock off.

**QC Inspector.** Record the QC result while a recovery case is awaiting QC. The manager still approves the release back to available stock.

**Admin.** Everything the manager can do, plus users, roles, numbering, approval rules, and the valuation method.

**Viewer.** Read the dashboard, stock, and requests. Do not change masters or post stock.

**Planner.** Read stock and requests. In the current permission map this role does not open Planning / Reorder. Reorder rules and purchase suggestions stay with the Warehouse Manager and Admin. The dashboard says planning changes stay with the manager.
