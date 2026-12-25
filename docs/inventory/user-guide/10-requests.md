# Requests

**Menu:** Requests  
**Title:** Inventory Requests  
**See the menu:** `inventory.requests.view` or `inventory.requests.create`

| Role | What they can do |
|---|---|
| Requester | Create and follow their own requests. This is their only work. |
| Admin | Create, approve, issue, and send a purchase request to Procurement |
| Warehouse Manager | View, approve, and issue. Does not create, and does not send to Procurement |
| Operator | View, and the issue permission. Does not create or approve |
| Viewer and Planner | View only |

## Create a request

**New Stock Request.** You are the requester. The form does not let you file it as someone else.

1. **Select items.** “Add items to your request.” You may request an out-of-stock item. Filters: All stock, In stock, Low stock, Out of stock.
2. **Review quantities** in the request cart. “Stock availability is indicative and will be confirmed during fulfillment.”
3. Request details: who it is for or which department, the required date, and purpose or notes. Notes are required.
4. **Submit Request.**

A normal submit is status **submitted**. The model can also store a **draft** if you save without submitting. Default type is a stock request.

Types the model can show: Purchase Request, Purchase Return Request, Stock Request, Material Request, General Request. Priorities: low, normal, high, urgent.

Purchase Request and Purchase Return Request are forced to Procurement. On submit they are stored as **sent to procurement** with approval already marked approved. They are not left in the warehouse approval queue. Fulfillment becomes procurement pending, or return requested.

## Status words

draft, submitted, under review, approved, rejected, in progress, partially fulfilled, shortage, sent to procurement, completed, closed, cancelled.

The approval queue filter also lists **Pending approval**. Treat that as still waiting for a decision.

## Tabs

- **New Request** — the form above.
- **Incoming Requests**, titled **Approval Queue**. “Review submitted requests requiring a decision.” Rows in submitted, under review, or pending approval. **Review**.
- **My Requests** — what you filed.
- **Fulfillment** — approved, in progress, partially fulfilled, sent to procurement, or shortage. “Fulfillment changes when a confirmed outward is posted. Preparing demand alone does not change stock.” The path tells you to open Outwards.
- **Completed**

Cards: Loaded Requests, Awaiting Review, Approved (“ready for fulfillment”), Partial Issues, Shortage Risk.

## Approve and fulfill

Warehouse Manager or Admin:

1. Open **Incoming Requests** and **Review**.
2. Approve or reject. Approval message: “Approved. Generate a supply plan, reserve available stock, then create Outbound.”
3. The request moves to **Fulfillment**. Stock is still unchanged.
4. Open **Outwards**, pick against that approved request, and confirm the issue. That confirmation is what reduces stock and moves fulfillment.
5. Close the request when the issue is done. Close needs approve or issue permission.

Other actions exist for approvers: start (in progress), mark shortage, assign a person, and cancel. Cancel is also available to the person who can create, on their own open request.

**Send to Procurement** needs `inventory.requests.send_to_procurement`, which Admin has and Warehouse Manager does not. Use it when the warehouse cannot supply the line and a purchase must be raised. Purchase-type requests already take this path on submit.

Procurement bridge labels you may see later: Waiting on Procurement, Accepted by Procurement, Rejected by Procurement, Procurement in progress, Procurement sent a PRN update, PO accepted and awaiting receipt. None of those labels add stock. The receipt is Inwards after the goods arrive.

## What not to do

- Do not Stock Out the same items and also confirm an outward for the same request. One issue, one deduction.
- Do not treat “approved” as “issued.” Approved means the warehouse may pick.
- A requester cannot approve their own demand. They watch My Requests and answer questions in the notes.
