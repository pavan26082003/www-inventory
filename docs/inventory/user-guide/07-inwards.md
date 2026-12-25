# Inwards

**Menu:** Inwards  
**Title:** Inwards Management  
**Who:** Warehouse Manager and Admin supervise. Operator executes.  
**Permission to see the menu:** `inventory.inwards.view`

This is the receiving queue. It is not Stock In. A new expected receipt does not increase stock. The footer says stock is added only on a confirmed receipt. Stock In is a direct voucher that posts immediately. Use Inwards when someone must check the goods before they become available.

## Two screens, one queue

If you have `inventory.inwards.manage` (manager and admin), you see the supervisor page: “Supervise the shared receiving queue, resolve exceptions and approve stock posting.”

If you only have view and execute (operator), you see: “Claim available receiving tasks, scan and record goods, then submit for review.”

Managers do not claim tasks and do not type the counted quantities. Operators do not confirm the posting.

An operator can claim a task only as an active Factor-linked employee whose role is Operator (or the older store-keeper and inwards-employee keys).

## Manager

Tabs: Overview, Available Queue, In Progress, Review Queue, Exceptions, History.

Actions:

- **New Expected Receipt**
- **Assign Employee**
- **Release to Queue**
- **Cancel Receipt**
- **Return for Correction**
- **Approve Receiving**
- **Confirm Receipt & Post Stock**

### Create the expectation

1. **New Expected Receipt**.
2. Choose the warehouse, a reference (up to 150 characters), and 1 to 50 lines of stockable items.
3. The receipt is numbered `INW-######`. Status is **Draft**. Work state is **Available**.

This is the Prepare step. Stock has not moved.

## Operator

Tabs: Available Tasks, My Tasks, Submitted, My History.

1. Open **Available Tasks**.
2. **Claim & Start Receiving**. Work state becomes in progress. The stage is **Receive & Verify**.
3. Enter accepted quantity and rejected quantity. Accepted plus rejected cannot exceed the expected quantity.
4. Put accepted goods in an active stock-holding location. You cannot choose quarantine, QC-hold, receiving staging, or outbound staging for accepted goods. When the line asks for a putaway location, that is where the accepted quantity will sit after posting.
5. If you rejected any quantity, record the damaged or refused goods: reason, note, and a quarantine or QC-hold location. Then **Confirm Physical Placement**. Rejected quantity never becomes available stock.
6. **Submit for Manager Review**.

Damage reasons: Physical damage, Quality failure, Wrong item, Packaging damage, Other.

There is no separate QC inspection step on the receipt. Quality failure plus a quarantine or QC-hold location is the rejection path. The QC Inspector role does not claim inwards tasks. QC work on company stock that is already in recovery sits in Damage & Recovery.

## Manager review

The stage is **Manager Review**. The operator’s submit sets the work to awaiting review.

- **Approve Receiving** sets the receipt ready to post.
- **Return for Correction** needs a note. The operator sees **Correction Required** and fixes the quantities.

**Confirm Receipt & Post Stock** posts only the newly accepted quantity. The receipt stays open until the expected quantity is fully accepted or rejected. Then the status is **Posted** and the work state is **Completed**.

You need `inventory.inwards.confirm` for that button. Operator does not have it.

## Status words

Receipt filter: **Draft**, **Receiving**, **Posted**, **Cancelled**.

Work-stage labels: **Available**, **In Progress**, **Correction Required**, **Awaiting Review**, **Approved for Posting**, **Completed**, **Cancelled**.

After rejected goods are placed, a manager disposition can be Hold, Return to Supplier, or Dispose (pending). Resolve actions are **Confirm Supplier Return** and **Confirm Disposal**. Those do not put the rejected goods back into available stock.

## What to do on the dock

1. Manager creates the expected receipt from the supplier document before the vehicle is unloaded, or as soon as it arrives.
2. Operator claims it, counts, and splits accepted from rejected.
3. Operator submits.
4. Manager approves, then confirms. Only then does Current Stock increase.
5. If the delivery was never expected and nobody is going to count it in this queue, a manager may instead use Stock In with reason Purchase / Received Stock. Do not do both for the same delivery.
