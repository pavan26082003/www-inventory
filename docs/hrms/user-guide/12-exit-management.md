# Exit Management

Exit is how a person leaves: resignation, and for HR also termination, retirement, contract end, or other. Clearance, the exit interview, documents, and final pay sit here. Monthly payroll stops including the person once settlement is open.

## What you see in the menu

The sidebar shows one item, based on your permissions:

| You are | Menu label | Screen |
|---|---|---|
| HR or admin with exit case, workbench, clearance, settlement, or settings rights | Exit Management | The V2 exit desk |
| An employee with self-service exit rights and a visible exit case or a pending exit acknowledgement | My Exit | Your own case |
| Someone who only has department clearance tasks | Exit Tasks | The tasks assigned to your department |
| Someone with the manager or case queue, without the full desk | Exit Cases | The review queue |

A normal employee does not see Exit on an ordinary day. The menu appears when there is a case or a pending acknowledgement to look at. People who qualify for the full Exit Management label do not also get a My Exit label.

## How a resignation starts

1. The employee opens **Requests** and submits **Exit / Resignation**. The type is resignation. The reason and the requested last working day are required. Status starts as pending. A second resignation is blocked while one is pending, under intake review, or returned for information.
2. The assigned reviewer (the department manager, or HR if there is no manager) opens the request. There is no Approve button. They choose **Take into Exit Management**. They cannot take their own request. They can **Return for Information** first if the last working day or the reason is unclear.
3. HRMS creates the exit case as a draft and submits it immediately, so it lands as **Review** (status submitted). The request becomes **Converted to Exit Management**.
4. HR can also **create a case** directly, without a request, for **Resignation**, **Termination**, **Retirement**, **Contract End**, or **Other**.

## Case statuses in the current desk

The path is draft, then submitted, then offboarding, then completed.

| Label on screen | Meaning |
|---|---|
| Draft | Created and not yet submitted. Direct creates are submitted immediately, so you rarely sit here. |
| Review | Submitted and waiting for HR to confirm terms and start offboarding. |
| Offboarding | Approved. Tasks are running. |
| On Hold | Paused. |
| Withdrawal Pending | The employee asked to take a resignation back. |
| Withdrawn | HR accepted the withdrawal. |
| Completed | Last day reached, tasks done, settlement finalized, Employee Master updated. |
| Rejected | Closed without an exit. |
| Cancelled | Voided. |

There is no separate “manager review” status on this desk. The reporting manager is stored on the case and can own clearance tasks. The approval that starts offboarding is recorded as HR approval.

An older exit engine still has a longer chain (manager review, HR review, approval pending, notice, final day, settlement, closure). That engine writes the older exit records. The menu desk you open as Exit Management is the shorter V2 path above. If My Exit is visible because of an older record, follow the instructions on that screen. They can mention manager recommendation and HR policy review.

## What HR does on a case

Tabs: **Overview**, **Offboarding**, **Settlement** (after offboarding has started), **Interview**, **Documents**, **Timeline**.

1. On Review, confirm last working day, notice days, any notice waiver, whether a replacement is needed, the manager, and the HR owner.
2. Start offboarding. Status becomes **Offboarding**. Tasks are generated from templates.
3. Workstreams are **HR**, **Manager**, **Employee**, **IT / Admin**, and **Finance**. Task statuses are **Pending**, **In Progress**, **Completed**, **Blocked**, and **Skipped**.
4. A required task can be waived only with a reason of at least 8 characters. Some tasks ask for proof.
5. Run the **Exit Interview** and collect **Exit Documents** on those tabs.
6. Open **Settlement**. Statuses are draft, ready, finalized, and cancelled. The screen says exit pay through the confirmed last working day is calculated here, not in Monthly Payroll. Mark the draft **Ready**, then finalize it. While settlement is open, the employee is excluded from the normal payroll month.
7. **Complete** is available from Offboarding only when readiness is true: required tasks are done (or an empty checklist was approved and audited), the confirmed last working day has been reached, and settlement is finalized. Employee Master is then updated and the status is **Completed**.

## Withdrawal

Withdrawal is only for a **Resignation**, and only from **Offboarding** or **On Hold** after approval. The case becomes **Withdrawal Pending**. HR either marks it **Withdrawn** or resumes offboarding.

If the original request was already converted, the employee cannot withdraw it from Requests. They use the withdrawal action on the exit case.

## Department tasks

If your only exit permission is department tasks, you see **Exit Tasks**. Complete the items assigned to your function (IT equipment, finance dues, and similar). You do not see other people’s settlement amounts unless you also have the exit desk.

## Manager responsibilities

A manager can view the manager queue and review team exit cases, and can take an assigned resignation request into Exit Management. After the case is in offboarding, complete the manager workstream tasks. You do not finalize settlement unless you also have settlement permission. HR does that.

## Employee responsibilities

1. Submit the resignation in Requests with a real last working day and a clear reason.
2. Answer a return-for-information promptly.
3. When My Exit or your task list appears, complete every employee task and attend the exit interview.
4. Do not expect the monthly payslip to include exit pay. That amount is the settlement on the exit case.
5. If you want to stay, ask for withdrawal while the case is in offboarding or on hold, and wait for HR.

## What completion changes

Completed exit updates the employee record through Employee Master. The directory can then show a separation status. Payroll lists the person under **Excluded by Exit Management** for months they should not be paid in the normal run. Do not also deactivate them by hand before the case is complete, or clearance tasks lose their owner.
