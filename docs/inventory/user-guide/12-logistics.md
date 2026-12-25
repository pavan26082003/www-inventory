# Logistics

**Menu:** Logistics

“Challans document the goods. Gate passes authorize them to leave. Stock moves only when the exit is confirmed.”

| Screen | Who sees it |
|---|---|
| Overview | Admin and Warehouse Manager. A logistics coordinator does not have the overview key, so they do not see this item. |
| Challans | Coordinator, and managers who can prepare or manage outwards |
| Gate Passes | Coordinator sees **Gate Passes**. A gate-only user sees the same page labelled **Gate Verification** |
| Returns | Coordinator and managers |

A logistics-only user is sent to Challans. A gate-only user is sent to Gate Verification. They also get My Profile instead of Settings.

## Logistics Coordinator

Prepares challans and passes, and records returns of good quantity. Cannot approve, cancel, or confirm the gate exit.

1. Start from an approved outward that was released as an external movement. **New Challan** says “Start from an approved outward.”
2. The drawer says: confirm the approved outward, then generate the challan and gate pass. Stock is not posted here.
3. The challan stays **Draft** or moves to **Awaiting approval**, because you cannot approve it.
4. After a manager approves, the gate pass can be exited by the gate verifier. You do not press that confirmation.
5. When goods come back, record the good quantity on **Returns**. Recording a return does not make them available stock. “Stock stays in custody until it is accepted.” Damaged or missing return quantities are rejected on this register. Those belong in damage handling, not in a “good return” line.

## Warehouse Manager and Admin

You can approve, cancel, and confirm an exit because you manage outwards.

Use that when you are covering the gate yourself. The normal split is: coordinator prepares, you approve, gate verifier confirms the physical exit.

You can also accept a return into stock. The coordinator can record it. They cannot accept it into available stock.

## Gate Verifier

You only verify approved passes and confirm that the goods left.

The page title is **Gate Verification**. You see passes that are **approved** or **released**. Filters for you are **Awaiting exit** and **Release history**.

**Gate Exit:** “Confirm the person, the vehicle when there is one, and the quantities. This confirmation posts the stock movement once.”

Exit is allowed only when the pass is **approved**. It sets the pass to **released**. If the issue is returnable, the challan becomes **awaiting return**. Otherwise the challan is **completed**.

You cannot prepare a challan, approve a pass, or cancel one. If the pass is still awaiting approval, send the driver back to the coordinator and the manager. Do not release goods on a draft.

## Status words

Challan filters: Draft, Awaiting approval, Approved, Goods released, Awaiting return, Completed. Cancelled is a real status and is not in that filter list. Look at the document if a number seems to have vanished.

Gate pass statuses: awaiting approval, approved, released, cancelled, expired. Other users also see Pending approval, Goods released, and Cancelled / expired.

Return filters: All open, Due today, Overdue, Partially returned, Fully returned. A recorded return row is stored as recorded.

## Purpose and transport

Purposes you can use: customer delivery or pickup, employee collection, field sales (returnable), product demonstration, sales sample (returnable), repair and service, job work, supplier return, department issue.

Branch transfer and warehouse transfer exist as stored purposes and are blocked: “Use the existing stock transfer workflow until destination receiving is integrated.” Moving stock between your own warehouses is Stock Transfer, not a gate pass.

Transport: hand carried, company vehicle, private vehicle, courier or external transporter.

## What posts stock

| Step | Stock |
|---|---|
| Create challan and gate pass | No change |
| Manager approves the pass | No change |
| Gate confirms exit | On-hand decreases once |
| Coordinator records a return | No change. Custody is noted |
| Manager accepts the return | Then the quantity can become stock again through the acceptance path |

Do not also Stock Out the same outward after the gate has confirmed. The exit already posted it.
