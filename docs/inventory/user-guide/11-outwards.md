# Outwards

**Menu:** Outwards  
**Title:** Outwards Management  
**Who:** Warehouse Manager and Admin supervise. Operator picks.  
**Permission to see the menu:** `inventory.outwards.view`

There is no separate Pack step. The stage bar is **Prepare**, **Pick Goods**, **Manager Review**, **Confirm Issue**.

Picking reserves stock and does not deduct it. The footer says stock is deducted at confirmed handover only. For an external movement, stock is deducted later, when the gate verifies the exit, not on this page.

## Manager

You see this when you have `inventory.outwards.manage`.

“Assign picking, review submitted work, and confirm the stock issue.”

Tabs: Overview, Ready Queue, Assignments & Picking, Pending Review, Exceptions, History.

**New Manual Outward** creates a draft only. It does not issue stock. Use it when there is no request. A request-sourced issue must already be **approved**, and the request must not be completed, closed, cancelled, or rejected.

Review actions:

- **Return for Correction** — the picker must fix the quantities. A note is part of the return.
- **Approve Picking** — you must choose the release type:
  - **Internal issue — goods stay within premises**
  - **External movement — Challan & Gate Pass required**
- A partial pick needs **Approve a partial pick** and a reason.

Internal release asks for the receiver, the destination, optional remarks, and **Confirm Approved Issue**. That posts the stock voucher.

External release is **Hand over in Logistics**. Do not confirm an internal issue for goods that are leaving the premises. The handover action itself requires the release type to be internal and the work to be ready to post. External goods go to Logistics. Stock posts when the gate confirms the exit.

## Operator

“Claim a picking task, reserve the quantities, and submit them for review.”

Tabs: Available Tasks, My Work, My History.

1. **Claim & Start Picking** on an available task. You must be an active Operator (or the older store-keeper or outwards-employee key).
2. Pick from pickable stock-holding locations. Record the quantity you actually hold. At least one held quantity is required before you submit. This step reserves that quantity. Available stock for everyone else drops by the reservation. On-hand does not drop yet.
3. **Submit for Manager Review**.

You do not get **Confirm Approved Issue**, even though the operator permission set includes a handover key. The confirm button is for the manager. The model also requires manager permission to hand over.

## Status words

Filter labels: **Available**, **Picking**, **Pending Review**, **Approved to Issue**, **Correction Needed**, **Issued**, **Cancelled**.

Issue status values: draft, picking, posted, cancelled.

Work states: available, in progress, submitted, ready to post, needs correction, cancelled. After custody has transferred, the issue cannot be cancelled from this queue.

Exceptions count issues whose source sync failed. Open that tab before you create a second outward for the same request.

## A clean internal issue

1. The request is approved, or the manager creates a manual draft.
2. The operator claims, picks, and submits.
3. The manager approves an internal release and confirms.
4. On-hand falls. The request fulfillment moves because a confirmed outward was posted.
5. Current Stock and the ledger show a stock-out. Reserved quantity for that pick is released as part of the issue.

## A clean external issue

1. Pick and manager approval are the same, with release type **External movement**.
2. The manager hands the issue to Logistics instead of confirming stock here.
3. The coordinator prepares the challan and gate pass.
4. A manager approves the pass.
5. The gate verifier confirms the exit. That confirmation posts the stock once.

Stopping after “Approve Picking” leaves the goods reserved and still on hand. Finish the internal confirm, or finish the gate exit, or return the task so the reservation can be released.
