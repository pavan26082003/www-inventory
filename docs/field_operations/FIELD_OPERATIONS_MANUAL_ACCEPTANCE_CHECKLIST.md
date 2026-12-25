# Field Operations — Manual Acceptance Checklist

Use after the Cursor QA pass. Sign each row Pass / Fail / Blocked.

**Suggested accounts:** Field employee A · Field employee B · FO manager · User with no FO access  
**Devices / widths:** 375 · 390 · 430 · 768 · 1366 · 1536 · 1920

---

## 1. Navigation & modes

- [ ] Employee sidebar shows only **My Field Work** and **My Travel & Claims**
- [ ] Manager sidebar shows Overview, Field Work, Live Tracking, Travel & Claims (+ Settings if manage)
- [ ] Dual-role user sees both employee + manager links
- [ ] Hash/sidebar navigation lands on the correct workspace (Settings never shows Overview)
- [ ] Direct URL `#field-operations-settings` as employee returns **403 / denied** (not Settings UI)
- [ ] Direct URL `#field-operations-overview` as employee-only returns **denied**



## 2. Field team / eligibility

- [ ] Enable employee A in Settings → Field Team; assign work succeeds
- [ ] Disable profile; new assignment to A is blocked
- [ ] Employee Master name/dept still identity source on cards



## 3. Manager create → employee visibility

- [ ] Manager creates Field Work for A (type, site, date, destination, tracking/proof flags)
- [ ] Item appears in manager Field Work
- [ ] Same item appears in A’s **My Field Work** only (not B)



## 4. My Field Work layout

- [ ] Desktop: **Map | Assignments | Selected Assignment** (no Next Actions)
- [ ] Empty date: map stays visible; panels stay balanced; detail empty state clear
- [ ] Click card → right panel updates (title, status, actions)
- [ ] Map focuses selected destination when coordinates exist
- [ ] Mobile ≤820: list first; selection opens detail with Back; no horizontal scroll



## 5. Execution (employee A)

- [ ] **Start Work** only when assigned/accepted; B cannot start A’s job
- [ ] Tracking session starts / recovers; status becomes in-progress
- [ ] Second Start does not create a second active session
- [ ] Live Tracking (manager) shows A when GPS updates
- [ ] Add Proof (supported file) links to assignment/session; B cannot open A’s proof
- [ ] Complete with notes; further Start blocked; manager sees completed/reviewable



## 6. Manager review

- [ ] Authorized manager opens completed work, reviews evidence, approve/clarify/reject
- [ ] Employee sees resulting status; history/proof preserved



## 7. Attendance boundary

- [ ] Field Work shows attendance relationship / mismatch if supported
- [ ] Completing field work does **not** silently change Attendance punch truth



## 8. Travel Budget (assignment-level)

- [ ] A requests budget from own assignment; amount + reason saved
- [ ] Duplicate open request blocked
- [ ] Manager approves/adjusts; A sees status/amounts
- [ ] B cannot request/view A’s budget
- [ ] Monthly Claims UI remains separate from Budget



## 9. Monthly Travel Claims

- [ ] Multiple completed trips in month appear with GPS vs planned separation
- [ ] Odometer end ≥ start; distance calculated; raw GPS unchanged
- [ ] Expense add updates totals; foreign user cannot edit
- [ ] Submit once per brand+employee+month; duplicate → **409**
- [ ] Manager adjusts distance/expense with reason; submitted vs approved values distinct
- [ ] Status path stops at Finance handoff — **no Paid / no HRMS ledger**



## 10. Settings

- [ ] Cards load real values; editable saves work; read-only cards stay factual
- [ ] Non-manage user denied Settings



## 11. Negative access

- [ ] No-FO user: no FO nav; APIs 403
- [ ] Employee cannot open other employees’ detail/tracking/claims via crafted IDs



## 12. Responsive smoke

- [ ] Each FO screen at listed widths: no overflow, usable tabs/actions, map readable

---

**Sign-off**


| Role    | Name | Date | Result |
| ------- | ---- | ---- | ------ |
| QA      |      |      |        |
| Product |      |      |        |


