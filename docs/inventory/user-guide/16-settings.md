# Settings

**Menu:** Settings  
Admin sees the full configuration. Other roles see a smaller set. Logistics Coordinator, Gate Verifier, and Recovery Operator do not see Settings. They see **My Profile**.

The Settings button opens three tabs: **Company**, **Administrator**, and **Preferences**. Numbering, approvals, and valuation are separate pages inside the settings workspace. The workspace can also show Users, Roles, Context, Profile, and Appearance when you are allowed to open them.

An older operations file describes reserve-after-approval and shortage handling. That file is not what the Settings button opens. Do not look for those three switches on the live Settings tabs.

## Company

Badge: **Managed in Factor.**

You can view company name, brand code, current branch, and branch code. **Switch branch** among Factor contexts you are allowed to use. **Refresh** reloads Inventory in the branch you picked.

You cannot edit the company name, logo, or membership here. Do that in Factor, then refresh. Reports and stock follow the branch you switched to. Run them again after a switch.

**Company & Branch Context** is the same rule on its own page: reload, view the active scope, switch an authorized context.

## Administrator

Badge: **Managed in Factor.**

View name, email, phone, Factor user ID, identity status, access level, branch, and Inventory roles. **Refresh**. Nothing here writes back to Factor. The note sends you to **Users & Access** to change roles.

## Preferences

Pick an accent: Graphite, Lavender, Indigo, Royal, Teal, Violet, Coral, or Slate. It is saved in this browser only. Light and dark stay on the top-bar sun and moon control. The screen says these choices do not change stock or approval behavior.

**Appearance** is a fuller accent page with the same rule.

## Numbering rules

**Numbering Rules** configures readable numbers for requests, stock vouchers, transfers, adjustments, and count sessions. Inventory documents use these sequences.

**Add rule**, **Preview**, **Reset**, search, filter Active or Inactive, edit, and **Save**.

Fields: document name, prefix, reset rule (**Yearly**, **Monthly**, **Daily**, **Never**), and next number. The table shows document, prefix, format, reset, next number, and status.

Defaults you will see:

| Document | Prefix | Reset |
|---|---|---|
| Stock Request | REQ-INV | As loaded |
| Stock In | SIN | As loaded |
| Stock Out | SOUT | As loaded |
| Transfer | TRF | As loaded |
| Adjustment | ADJ | As loaded |
| Count Session | CNT | As loaded |
| Gate Pass | GP | Monthly |
| Item Code | ITM | Never |

Yearly and monthly resets put the year, and the month when monthly, into the number. Preview before you save. Changing the next number to something already issued will collide. Reset only when you intend to return to the shipped defaults.

Inwards receipts (`INW-######`) and damage cases (`DMG-######`) follow their own sequences. Do not expect the Stock In prefix to renumber an inwards receipt.

## Approval rules

**Approval Rules** defines who must approve before stock requests, transfers, adjustments, opening stock, and quarantine releases affect stock. The drawer says stock posting stays blocked until the approval route completes.

**New rule**, open a row, **Save rule**, **Reset** to defaults, **Simulate** or **Test route**, and toggle Active or Draft.

Action types: Adjustment, Transfer, Request, Opening Stock, Quarantine. You also set a condition, a threshold, the approver role, an SLA, status (Active, Draft, Inactive), and risk (Low, Medium, High).

Enforcement matters. A saved rule blocks a post only when enforcement is on and “block posting until approved” is on, and the movement matches (for example any negative adjustment, a value over the threshold, or an inter-branch transfer). Direct Stock In and Stock Out on the floor still post immediately when no rule matches them. Inwards and Outwards already have their own manager confirm step. Do not add a second approval rule for those queues unless you mean to stop the confirm as well.

Use **Simulate** before you activate a high threshold, so a normal receipt is not stuck.

## Valuation method

**Valuation Method** is how Inventory calculates stock value for reports and the Finance handoff. The choice is saved and audited.

Pick one and **Save method**. Confirm the dialog. **Audit preview** shows the effect on current balances.

| Method | Meaning |
|---|---|
| FIFO | First purchased stock is assumed issued first |
| Weighted Average | Average cost is recalculated from quantity and value. This is the default |
| Standard Cost | The predefined cost on the item master or cost sheet |

**Recent valuation audits** is read-only. In production, a method change should be blocked after financial closing unless it is approved. Agree the method with Finance before the first close. After that, treat a change as a finance event, not a display preference.

Zero cost on the Valuation Report means quantity without a usable cost. Set standard cost on the item, or unit cost on the receipt. The method alone cannot invent a cost.

## My Profile

Narrow roles open **Factor Profile** instead of Settings.

It shows Factor as the identity source, account status, how many Inventory roles you have, the branch, verified name, email, phone, Factor user ID, and the operational roles. There is no edit action. Name, email, phone, photo, and company or branch membership cannot be changed in Inventory.

The settings workspace, if you open profile from it, can still show Context, Profile, and Appearance. Stock policy stays hidden.

## What to set up once

1. Switch into the correct branch.
2. Confirm numbering prefixes with the people who file paper copies.
3. Turn on only the approval rules you will actually staff.
4. Save the valuation method Finance expects.
5. Then post opening stock. Numbers and cost get much harder to unwind after the first month of movements.
