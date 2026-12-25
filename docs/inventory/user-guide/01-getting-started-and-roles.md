# Getting started and roles

Inventory is the warehouse module for one company and branch. You sign in through Factor. Inventory then loads the roles stored on your Inventory user and shows only those menus.

## The shell

- **Sidebar.** Dashboard, Setup / Masters, Codes & Labels, Inwards, Stock Control, Planning / Reorder, Requests, Outwards, Logistics, Damage & Recovery, Reports, Users & Access, and Settings. Groups expand.
- **Search.** The top search is hidden for logistics-only, gate-only, and recovery-only users.
- **Theme.** The sun/moon control switches light and dark. Accent colours are a browser preference and do not change stock.
- **Phone.** The menu sits behind the menu button.

The company name and branch in the sidebar come from Factor. Switch branch from Settings → Company when you are allowed into more than one context.

## The ten roles

These are the roles the User Directory and Roles & Permissions screens assign. The permission set is fixed for each role.

| Role | What this person is here to do |
|---|---|
| Admin | Full control: masters, stock, planning, reports, settings, and who can sign in. |
| Warehouse Manager | Run the warehouse: masters, receiving confirmation, picking confirmation, counts, reorder, and reports. |
| Operator | Floor work: claim receipts, claim picks, direct stock in and out, and count. Does not confirm posting. |
| Recovery Operator | Finish repair and rework that a manager already authorized. Cannot approve recovery or write stock off. |
| QC Inspector | Inspect and record a QC result, reject, and work quarantine release. Does not run the receiving queue. |
| Logistics Coordinator | Prepare challans and gate passes, and record returns of good quantity. Cannot approve, cancel, or confirm the gate exit. |
| Gate Verifier | Check an approved gate pass and confirm that the goods physically left. That confirmation posts the external issue. |
| Planner | Read the dashboard, stock, and requests. Planning changes stay with the manager. This role does not open Planning / Reorder. |
| Viewer | Read the dashboard, stock, and requests. Does not change masters, planning, or reports. |
| Requester | Create and follow Inventory requests only. |

Older key names still resolve if they were stored earlier. Examples: `store_keeper` behaves as Operator, `inventory_manager` as Warehouse Manager, `logistics_coordinator` as Logistics Coordinator, `request_user` as Requester. The screen you use shows the ten labels above, not those aliases.

A company owner in Factor keeps owner access. Assigning roles does not remove that.

## What each role should open first

**New operator.** Dashboard, then Inwards → Available Tasks, and Outwards → Available Tasks. Read Current Stock before you issue. Do not look for a Confirm button. Submit for manager review.

**New warehouse manager.** Item Masters and Warehouse Masters, so the catalogue and locations exist. Then Inwards → Review Queue and Outwards → Pending Review. Post Stock Audit only after every line is counted and submitted.

**New requester.** Requests → New Request. Add items, set the required date and purpose, and submit. Watch My Requests.

**New logistics coordinator.** Challans. Start from an approved outward. The document stays in draft or awaiting approval until a manager approves it.

**New gate verifier.** Gate Verification. Only approved passes can be exited. Confirming the exit posts the stock once.

**New recovery operator.** Damage & Recovery → Available Tasks. Claim, repair, submit. Stop there.

**New admin.** Users & Access, then Settings → Numbering and Approvals, then the manager’s warehouse setup.

## Menus that depend on the role

| Menu | Admin | Warehouse Manager | Operator | Requester | Viewer | Logistics | Gate | Recovery |
|---|---|---|---|---|---|---|---|---|
| Dashboard | Yes | Yes | Yes | No | Yes | No | No | No |
| Item / Warehouse / BOM masters | Yes | Yes | No | No | No | No | No | No |
| Codes & Labels | Yes | Yes | Yes | No | View identifiers | No | No | No |
| Inwards | Yes | Yes | Execute | No | No | No | No | No |
| Stock Control | Yes | Yes | Yes | No | View only | No | No | No |
| Planning / Reorder | Yes | Yes | No | No | No | No | No | No |
| Requests | Yes | Approve and fulfill | View and issue path | Create | View | No | No | No |
| Outwards | Yes | Yes | Execute | No | No | No | No | No |
| Logistics | Yes | Approve and exit | No | No | No | Prepare and returns | Gate only | No |
| Damage & Recovery | Yes | Approve | No | No | No | No | No | Repair only |
| Reports | Yes, including valuation | Yes, including valuation | No | No | No | No | No | No |
| Users & Access | Yes | No | No | No | No | No | No | No |
| Settings | Yes | Limited | Limited | No full settings | Limited | My Profile | My Profile | My Profile |

QC Inspector is not in that table as a column. They open the dashboard, look up items and identifiers, and record QC on a damage case. They do not claim inwards tasks.

Planner matches Viewer for reading, plus stock view. They do not get the Planning menu.

## Two ways stock moves

Keep these apart. Mixing them is the usual source of double quantities.

1. **Queues.** Inwards and Outwards. An operator records the work. A manager confirms. Stock increases on **Confirm Receipt & Post Stock**. Stock decreases on an internal **Confirm Approved Issue**, or on a gate exit for an external issue. Preparing a challan does not move stock. Picking reserves stock and does not deduct it.
2. **Direct vouchers.** Stock In and Stock Out. These post as soon as you click Post. Use them for opening quantities, a manual correction the manager has asked for, or a movement that is not going through the receiving or picking queue.

BOM save, code assignment, and a return recording do not change on-hand quantity.
