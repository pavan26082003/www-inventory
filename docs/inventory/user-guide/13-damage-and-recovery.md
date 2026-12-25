# Damage and recovery

**Menu:** Damage & Recovery  
**Who sees it:** Admin, Warehouse Manager (because they can approve adjustments), QC when they can inspect, and Recovery Operator  
**Footer:** “Stock posted only through authorized recovery.”

A recovery-only user sees this module and My Profile. They do not see the dashboard or stock menus.

Cases come from Inwards, Outwards, or Stock Audit. Numbers look like `DMG-######`. Unaccepted supplier goods use `REJ-######`.

## Two screens

Managers (and admin) see: Incoming Goods, Recovery in Progress, Manager Review, Completed.

Operators with the repair permission see: Available Tasks, My Tasks, Submitted, Completed.

## Status words

| Label | Meaning |
|---|---|
| Awaiting assessment | In quarantine. Nothing has been authorized yet |
| Under repair / Awaiting claim | Repair was authorized and can be claimed |
| Awaiting QC | Results were submitted and need an inspection result |
| Awaiting approval | QC is done and the manager has not released or written off |
| Recovered | Released back to a usable location |
| Written off | Authorized disposal is posted |
| Awaiting Inwards review, Supplier return pending, Disposal pending, Returned to supplier, Disposed | The rejected-receipt path, not a repair |

## Manager

While the case is in quarantine:

- **Authorize Recovery** sends a quantity to repair. Quantity you do not select stays in quarantine.
- **Send directly to QC** skips repair when the goods only need an inspection decision.

You do not type the repair result yourself when an operator owns the task.

**Approve Recovery** is the release. It needs a usable putaway bin and a confirmation that the goods were physically placed there. Supplier goods also need a confirmation that they are formally accepted. Accepted goods become company stock. Until this approval, the repaired quantity is not available to pick.

**Confirm write-off** is allowed from quarantine only, and only for someone who can approve adjustments. You must confirm that authorized physical disposal was completed on the premises. Status becomes written off. The recovery operator cannot run this. The on-screen button set may not show write-off even for a manager. The record still refuses the action unless the caller is the recovery manager.

## Recovery Operator

“Completes authorized repair and rework tasks. Cannot approve recovery or post write-offs.”

1. Open **Available Tasks** after a manager has authorized recovery.
2. **Claim Task**.
3. Do the repair.
4. **Submit Recovery Results**. Repaired quantity moves to QC. Failed quantity goes back to quarantine. “No stock becomes available yet.”
5. **Release Claim** if you took the wrong task and have not submitted.

Stop after submit. Approve Recovery will fail for you with “Recovery manager approval is required.”

## QC Inspector

You record the QC result while the case is awaiting QC (`inventory.qc.inspect`). You should not be the recovery manager on that case. The screen says the manager must approve the stock release.

You can also reject and work a quarantine release through the QC permissions. You do not claim inwards receipts and you do not post a write-off.

## How this meets the other modules

- Inwards rejections stay out of available stock and can become a `REJ` case.
- Stock Audit damage moves the damaged subset into quarantine and opens a damage case. Picking those balances stays blocked until the audit posts the damage movement.
- A logistics return cannot record damaged or missing quantity as a good return. Raise the damage here.
- Recovered stock becomes available only after **Approve Recovery** and putaway. Do not Stock In the same units again.
