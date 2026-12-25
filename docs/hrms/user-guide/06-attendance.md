# Attendance

**Menu:** Attendance  
The group appears when you have at least one of the attendance permissions below. Employees record their own day on My Profile → Self Attendance. This menu is the company register.

| Screen | Permission to see it | What it is for |
|---|---|---|
| Daily Attendance | `attendance.daily.view` | One day’s punches and calculated status. |
| Face Attendance Test | `attendance.face.enroll` or `attendance.settings.manage` | A supervised terminal to verify a face and punch. |
| Monthly Attendance | `attendance.monthly.view` | The month payroll will read. |
| Manual Attendance | `attendance.manual.view` | Type or import a day when a device did not. |
| Attendance Workbench | `attendance.corrections.view` | Decide corrections, leave, and overtime. |
| Attendance Settings | `organization_rules.view` | Shifts, weekly off, policies, holidays. |
| Attendance Settings V2 | `organization_rules.view` | The same rules in the newer layout, plus previews. |

Manage rights are separate (`attendance.daily.manage`, `attendance.monthly.manage`, `attendance.manual.manage`, `attendance.corrections.manage`, `attendance.settings.manage`). Without them the screen says you have read-only access.

A manager’s account shortcut may say **Team Attendance**. The sidebar name stays **Daily Attendance**.

## Daily Attendance

“Review synchronized punches and HRMS-calculated attendance” for the date you pick.

1. Choose the date.
2. Read the counts: **Total Staff**, **Present**, **Late**, **Absent**, **Pending** (no record yet), **Missed Punch**, plus chips for **Leave**, **Week Off**, **Half Day**, **WFH**, and **Holiday**.
3. Filter or search.
4. Open a row to see check-in, check-out, punches, and sessions.
5. **Export** or **Refresh** as needed. **Employee Details** opens the person.

Status filter: All Status, Present, Late, Absent, Pending, Missed Punch, On Leave, Week Off, Half Day, WFH, Holiday.

Pending means HRMS has no row yet. Do not treat pending as absent until the day has been reviewed.

## Monthly Attendance

“Review employee totals, payable days, worked time and exceptions. Payroll reads the latest approved Attendance data automatically.”

1. Pick the month.
2. Use **Employee Summary** for totals, or **Daily Coverage** for the grid.
3. Watch **Needs Review**, **Payable Days**, **Work Time**, and **Approved Hourly OT** (payable OT only).
4. Filter review status: All summaries, Needs review, Low attendance, High late count, Not calculated, Calculated, Locked.

This page shows who calculated or locked the month. It does not itself contain the Lock or Calculate button. Payroll will refuse to calculate while summaries are pending or evidence is still open. Clear the workbench and manual issues first.

## Manual Attendance

“Create and correct attendance when needed. Changes are audited and reflected in monthly totals.”

Use it when a device was down, a punch was missed and you are entering the outcome directly, or an approved field or WFH day must be written by HR.

1. Choose the date.
2. On **Manual Entry**, set status and punch times.
3. Pick a reason: Device offline, Missed punch verified, Approved field work, Approved work from home, HR administrative entry, Attendance system unavailable, or Other.
4. **Save Selected**.

**Bulk Apply** updates the people you selected. **Import CSV** is on **Import & History**.

Statuses you can set: Present, Late, Absent, Half Day, On Leave, Week Off, Holiday, Work From Home, Missed Punch.

A month that payroll has locked must be reopened by someone authorised before you can edit it. Leave and overtime approvals stay in the Workbench. Do not fake them as manual present days if a request is still open.

If you can only view, the page tells you that you cannot create or import records.

## Attendance Workbench

“Review corrections, leave and overtime.”

**Reload** refreshes the queues. Filter by type (Correction, Leave / LOP, Overtime), status (Pending, Approved, Rejected, Finalized), and sort.

Tabs: **Needs Review**, **Corrections**, **Leave / LOP**, **Overtime**, **History**.

### Corrections

Open **Attendance Correction Decision Panel**. You can **Save Note**, **Reject**, or **Approve & Apply**. Approval writes the daily attendance. Nothing hits payroll until the correction is approved and the month is later included in a payroll calculation. Rejection needs a decision note.

Employees raise these from Requests → Attendance Correction. The request is created together with the attendance case. Review happens here, not with the generic Approve button on Requests.

### Leave

**Approve** or **Reject** when you can manage the queue. Approval applies the leave policy, paid leave or loss of pay, and the daily attendance row. A returned leave shows **Waiting for Employee**.

Leave types the employee can request are Casual, Sick, Earned, and Unpaid, as full day or half day, and only when that type is enabled on their attendance policy. See the Requests guide.

### Overtime

Stages: **Awaiting Attendance**, **Ready to Finalize**, **Finalized**.

Actions: **Approve**, **Reject**, **Finalize Payable Overtime**, **Close as No Payable OT**.

Requested hours are not payable by themselves. HRMS checks them against the punches. Full-day OT (holiday or weekly off) pays one configured unit. Long hours on that request do not also add hourly OT.

## Attendance Settings

“Set the company work schedule, attendance policies and holiday calendar.”

### Work Schedule

- **Default Schedule** — **Edit Default**.
- **Shift Templates** — **Add Shift**, edit, activate or deactivate. Overnight shifts are marked.
- **Overrides** — **Add Override** for a dated exception.
- **Weekly Off** — primary weekly off, Saturday rule (No Saturday Off, All Saturdays, 2nd & 4th Saturday, 1st & 3rd Saturday), and whether the weekly off is paid.

### Policies

Scope can be Company Default, Branch, or Department, with effective from and to.

- **Attendance Rules** — late grace, full-day and half-day thresholds, sessions and breaks, missing punches.
- **Leave Rules** — which leave types exist and whether half days are allowed.
- **Overtime Rules** — whether OT is enabled, daily maximums, and whether past dates can be requested.

Missing punches: an open session stays in review. HRMS does not invent a check-out. If both punches are missing, the rule can **Mark Absent** or **Mark Missed Punch**. Incomplete sequences stay in the workbench.

### Holidays and calendar

**Add Holiday**, edit, or **Deactivate**. Types: Holiday, Optional Holiday. Scope: Company, Branch, or Department. Weekly offs stay under Work Schedule so they are not duplicated as holidays.

### Employee and face

**Sync all employees** pushes registration toward attendance. It does not enroll faces and does not change biometric templates. Enrollment stays on each employee’s Attendance & Face tab.

## Attendance Settings V2

The newer screen is titled **Attendance Settings** with a **V2 integration** chip. **Reload settings** refreshes it.

Work Schedule and Attendance Rules on this screen are the live HRMS settings. **Deductions & Bonuses** and **Leave & Requests** inside V2 are previews. The page says to save real settings only in a test company until those previews are verified. For production leave and holiday rules, use **Attendance Settings** (the non-V2 page) or the live V2 work-schedule and policy workspaces.

Live V2 workspaces:

- **Shifts**, **Weekly Off**, **Holidays & Calendar**
- **Attendance Policies** — present minimum, half-day minimum, late grace, early-exit grace, repeated-punch protection, authorised paid break, and whether both-missing punches become absent
- **Attendance Profiles** — mode Office, WFH, Field, or Hybrid

Profile options that change self attendance:

- **Allow Hybrid remote attendance without approved WFH**
- **Manager review required**
- **Enable multiple self-attendance sessions** (test use; the normal day is one in and one out)
- Evidence, all off until you tick them: enforce evidence, require GPS, require check-in photo, require checkout photo, maximum GPS accuracy

Evidence is opt-in per profile. Existing profiles keep working without GPS or a photo until you enable enforcement. The older “live photo required” label on the employee attendance editor is not what the punch checks. The punch checks the V2 flags.

Deduction and bonus rules on V2 are labelled demo rules. Do not treat them as payroll law.

## Face enrollment and the test page

Enrollment is on the employee record, tab **Attendance & Face**, by someone with **Enroll Employee Face Biometrics**. One photograph and its descriptor are stored together. The employee must have been told and must have agreed. You tick that consent on the form.

**Test Recognition** on the record does not punch.

**Face Attendance** (sidebar: Face Attendance Test) is a local or staging terminal. It verifies one consenting enrolled employee, then **Check In** or **Check Out**. Those punches are real: they update Daily Attendance. The page says camera matching is not a certified liveness check and should stay on a supervised terminal. Use it for a trial device, not as the employee’s everyday self-service button.

There is no Devices item in the Attendance menu. Device health is under Logs & Monitoring when that menu is enabled.

## How a normal day becomes payroll

1. The employee checks in and out (self attendance), or a device punches, or HR enters the day manually.
2. Daily Attendance shows the calculated status.
3. Exceptions become workbench items: missed punch, leave, overtime.
4. HR approves or rejects those items.
5. Monthly Attendance moves from Not calculated to Calculated, and the “Needs review” count drops.
6. Payroll can calculate the month only when every eligible employee has salary, the monthly summary is ready, and no attendance evidence is still open.

## Role cheat sheet

| Task | Employee | Manager | HR | Payroll | Admin |
|---|---|---|---|---|---|
| Punch own day | Self Attendance | Self Attendance | Self Attendance | Self Attendance | Self Attendance |
| See daily register | No | View | View and manage | View | View and manage |
| See monthly register | No | View | View and manage | View and manage | Via HR-level grants if assigned |
| Manual entry | No | No | Yes | No | If granted |
| Decide leave, OT, corrections | Raises the request | View the queue | Approve and apply | No | Yes |
| Change shifts and policies | No | No | Yes | No | Yes |
| Enroll a face | No | No | Yes | No | Yes |

Admin’s saved matrix includes daily attendance and corrections, face enrollment, and settings. It does not include the manual-attendance or monthly-manage keys that HR and Payroll hold. If an admin must type manual days or manage the monthly register, add those permissions on the matrix.
