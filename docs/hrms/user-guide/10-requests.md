# Requests

**Menu:** Requests  
**See the page:** `requests.view`, `requests.manage`, or `attendance.corrections.view`  
**Submit:** `requests.create`  
**Decide a generic request:** `requests.approve.assigned` or `requests.manage`

The screen is **Request Center**: create, track, and review employee requests from one place.

Employees see a shortcut labelled **Raise Request**. HR and admin see **Requests** as an inbox.

## The page

**Create Request** and **Refresh** are in the header.

Tabs: **Inbox**, **My Requests**, **Create Request**, **Archive**.

Cards: Pending Review, My Requests, Assigned Inbox, Linked Workflows, Approved, Closed / Rejected.

Filters: search, type, status, and **Clear**.

You always submit as yourself. A new request starts as **pending** (shown as **Submitted / Pending**). You can **Withdraw Request** while it is pending, under intake review, or returned for information. You cannot approve your own request.

## Status words

| Status | What it means |
|---|---|
| Submitted / Pending | Waiting for the assignee. |
| Under intake review | Someone has started intake. Used for exit and workplace concerns. |
| Returned for information | You must add what they asked, then it can move again. |
| Converted to Exit | A resignation was taken into Exit Management. |
| Converted to Employee Relations | A concern was taken into an ER case. |
| Approved | The reviewer accepted it. For leave and overtime the real decision is in the Attendance Workbench. |
| Rejected | The reviewer declined it. |
| Cancelled | Withdrawn or otherwise closed without approval. |

## Where a request goes

| Type | Default queue |
|---|---|
| Leave, overtime, exit | Department manager, or HR if you have no manager |
| Workplace concern, grievance, complaint | HR only. Never the person the complaint is about |
| Hiring, payroll query, document request | HR |
| Other types | HR, or Admin if the person submitting is a manager |

On the form, **Send request to** can be Auto HR Queue, a specific HR person, the department manager, or Admin. Use Auto unless you have a reason to name someone.

## Leave

Fields: title, reason, from date, to date, leave type, duration.

Leave types: **Casual Leave**, **Sick Leave**, **Earned Leave**, **Unpaid Leave**.  
Duration: **Full Day**, **First Half**, **Second Half**.

The type must be enabled on your attendance policy or the form refuses it. A half day is allowed only when that policy allows half-day leave, and only for a single date. The to-date hides itself for a half day. A half-day leave request is not the same thing as the attendance status Half Day.

If any month in the range is already finalized for payroll, you cannot submit. Ask HR to reopen that month first.

You do not get Approve or Reject on this row in Request Center. The reviewer opens **Attendance Workbench**. Approval there updates paid leave or loss of pay and writes the daily attendance. Balances follow the policy. Submitting the request does not deduct leave by itself.

## Overtime

Fields: title, reason, type, date, and for hourly OT the hours (0.5 to 24) plus optional expected start and end.

Types:

- **Hourly Overtime**
- **Full-Day OT** on a holiday or weekly off

Overtime must be enabled on the attendance policy. If retroactive requests are off, a past date is refused. Hourly hours cannot pass the policy daily maximum. Full-day OT is only for an eligible week off or holiday. A payroll-finalized month blocks the request.

Review is in the Attendance Workbench. Requested hours are not payable until they are authorised and checked against punches. Full-day OT pays one full-day unit. Extra hours on that same request do not add hourly OT.

## Attendance correction

Fields: date (this calendar month or the previous one only), type, requested check-in, requested check-out, requested status, optional evidence note, title, and reason.

Types: **Missed Check-In**, **Missed Check-Out**, **Wrong Time**, **Status Change**.

Requested status: Present, Late, Absent, Half Day, On Leave, Week Off, Holiday, Work From Home, Missed Punch, or keep the current status.

A payroll-finalized month blocks it. Saving creates the attendance case. If that case cannot be created, the request is removed so you do not have an orphan. Reviewers use **Open Attendance Workbench**. Approval updates the daily row. Submitting does not create a punch.

## Work from home

Fields: title, reason, from date, to date, work mode (**Full day** or **Half day**), and contact during WFH.

Your manager or HR can **Approve** or **Reject** on Request Center itself. Approval records that you are allowed to work remotely that day. It does not mark you Present and it does not prove hours. Your self-attendance mode switches to Work From Home or Hybrid / Remote Day only after the request is approved and covers today. Punch as usual that day.

## Hiring request

Fields: title, description, branch, department, designation, vacancies, hiring type (New Position, Replacement, Temporary, Internship), required by, experience, and skills.

A recruitment record is created immediately. Reviewers can open it in Recruitment and can still Approve or Reject the request while it is pending. The live Hiring board is driven by approved headcount. Treat this request as the ask, and the job opening as the separate recruiting step. See Recruitment.

## Exit / resignation

Fields: title, reason (required), requested last working day, optional attachment. The exit type is resignation. You cannot file a second one while one is pending, under intake review, or returned for information.

You cannot be approved or rejected on this screen. The assigned reviewer, if they are not you and they can convert exits, uses **Take into Exit Management**. They can **Return for Information** before a case exists. After conversion the label is **Converted to Exit Management** and they can **Open Exit Case**. You are told the resignation is now handled in Exit Management. Withdraw on the request is then refused. Use My Exit withdrawal if that screen is available to you.

A reviewer who can triage employee relations can also **Open Employee Relations Case** from the resignation. That does not replace the exit conversion. The button hides once an active ER case exists.

## Workplace concern, grievance, and complaint

Fields: title, description (required), optional person involved, optional attachment.

These cannot be approved or rejected as if they were leave. A reviewer with `hr_cases.triage` or `hr_cases.manage` uses **Take into Employee Relations**. The dialog asks for a category: Workplace Environment, Workplace Conflict, Manager Conduct, Bullying, Harassment, or Other HR Concern. The subject can stay unknown. **Return for Information** works before a case exists. After conversion the label is **Converted to Employee Relations**.

## Payroll query, document request, profile update, and other

These follow the generic path. The assigned reviewer can Approve or Reject while the request is pending.

| Type | What you fill in | What approval does |
|---|---|---|
| Payroll query | Title, reason, payroll month | Records HR’s answer. It does not change the payroll run. |
| Document request | Title, reason, document type (for example experience letter or salary certificate) | Asks HR to produce that document. |
| Profile update | Title, reason, which field (address, bank, phone). The form does not collect the new value. | Asks HR to change the record. Put the new value in the reason. |
| Other | Title and reason | A general HR or admin decision. |

## How to raise a request

1. Open Requests → **Create Request**.
2. Pick the type. Read the help under the form. Submission does not deduct leave, create payable overtime, or change payroll.
3. Fill the fields for that type. Leave the routing on Auto unless you must name a person.
4. Submit. Find it under **My Requests**.
5. If it returns for information, open it, add what was asked, and send it back.
6. Withdraw only if you no longer need it and the status still allows withdrawal.

## How to review

1. Open **Inbox**.
2. For leave, overtime, and corrections, choose **Open Attendance Workbench** and decide there.
3. For WFH, payroll queries, documents, profile updates, and other, Approve or Reject on the request. You must be the assignee, and you cannot decide your own.
4. For resignation, **Take into Exit Management**. Do not look for an Approve button.
5. For a workplace concern, **Take into Employee Relations** and set the category.
