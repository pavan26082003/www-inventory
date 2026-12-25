# My Profile and self attendance

**Menu:** My Profile  
**Who sees the sidebar item:** any signed-in employee who cannot open Employee Directory.  
**Who else can open it:** the account menu item **My Profile** (“Your employee record”) for HR, managers, and admins.

My Profile and Employee Details are the same record. When you open yourself, HRMS treats it as your profile and hides the staff-only sections.

## What you see on your own profile

| Section | What you do here |
|---|---|
| My Overview | Confirm who you are: code, joining date, department, designation, branch, employment type, probation, reporting manager, and department head. |
| My Employment | Read employment type, stage, status, work mode, joining, probation, and confirmation. You do not change these yourself. |
| Self Attendance | Check in and check out for today. |
| My HR Summary | Your attendance insight, appraisal, and payslips when those are available to you. |
| Company Documents | Policies and handbooks that apply to you. |

You do not see Employee Setup, Identity & Access, Attendance & Face, or the audit Activity tab. You do not upload your own personal documents or edit bank details from this page. Ask HR if those need a change, or raise a Profile update request.

On a phone (or a window 820px or narrower) the tabs become **My Profile sections**. Pick one, then use **Back** to return to the list.

## My Overview

The snapshot is the employment card HR maintains. Probation shows **Confirmed**, **In Probation**, or **Not set**.

**Key People** lists your reporting manager and the department HOD.

**Setup & Access** is a checklist. On your own profile the identity, bank, documents, and login steps that only staff maintain are omitted or locked. You are not expected to complete Employee Setup.

If self attendance is available today, Overview can offer **Open Self Attendance**.

## My Employment

This is a read view of:

- Employment type and status
- Attendance work mode (Office / On-site, Work From Home, Field, or Hybrid)
- Joining, probation start and end, confirmation, exit date
- Attendance and work schedule when you are allowed to see it: shift, required hours, policy, grace, weekly off, leave, overtime

**Change Employment** and **Change Attendance Mode** are for HR on someone else’s record. An employee cannot switch their own mode. A temporary work-from-home day comes from an approved Work From Home request, not from editing this page.

## Company Documents

Title: policies, handbooks, and official company documents that apply to you.

Counts: **Needs attention**, **Available**, **Acknowledged**.

1. Open **Company Documents**.
2. **Refresh** if a new policy was just published.
3. **View / Preview** or **Download**.
4. When the document asks for it, choose **I have read and acknowledge this policy**.

Draft company documents stay private until HR publishes them. You only see documents whose visibility includes you (everyone, your branch, or your department).

## Self Attendance

This is how you record your own day. It is not Field Operations, and it is not the face terminal.

### When you can punch

You must be an active employee. HRMS decides today’s mode on the server. The browser cannot pick a different employee or a different mode.

| Your situation | Label you see | Meaning |
|---|---|---|
| Approved work-from-home request covering today, and your profile is hybrid | Hybrid / Remote Day | Remote attendance is available for today. |
| Approved work-from-home request covering today | Work From Home | Remote attendance is available for today. |
| Attendance profile is field, mobile, or out of office | Mobile / Field Attendance | Field attendance is available for today. |
| Attendance profile is remote or work from home | Work From Home | Remote attendance is available for today. |
| Hybrid or flexible profile, and the company allows hybrid remote attendance without a WFH request | Hybrid / Remote Day | Remote attendance is available for today. |
| Any other active employee | Office / On-site | Office / On-site · Attendance for today. |

A pending WFH request does not by itself switch you to Work From Home. Until it is approved you stay on your permanent mode (usually Office / On-site). Field assignments and live tracking do not create attendance. If you are a field employee, punch here, and do your visit in Field Operations.

### The day’s sequence

1. No punch yet. The button is **Check In**. The status reads ready to check in.
2. After check-in, the button becomes **Check Out**.
3. After check-out, the day is **Attendance completed**. The button shows **Completed**.
4. If HR has enabled multiple self-attendance sessions on your profile, you can **Check In Again** after a completed session. That is a test-style setting. The normal day is one check-in and one check-out.

The page shows:

- The date and a live clock. The clock is the time on this device. The line on the page says attendance is recorded by HRMS.
- **Completed hours** from the saved daily record (`work_minutes`), formatted as hours and minutes. It is not a running stopwatch. While you are still checked in, HRMS has not finished the worked-time calculation.
- **Completed sessions** — 0 until you have checked out, then 1 for the normal single session.
- **Today’s punches** — each saved check-in and check-out with the server time. Empty until the first punch.

### Evidence (GPS and photo)

GPS and a live photo are optional and off unless HR turns them on for your attendance profile in Attendance Settings V2:

- Enforce configured evidence
- Require GPS coordinates
- Require check-in photo
- Require checkout photo
- Maximum GPS accuracy (meters), used only when GPS is required

When those are off, **Check In** and **Check Out** save immediately. HRMS stores the punch without a map point (`location_source` not captured). You do not get a location dialog. When a photo is required, the dialog asks only for the photo.

If **Manager review required** is on for the profile, the punch stays pending review. Otherwise a completed check-out is confirmed.

### What HRMS refuses

- A day already marked leave, holiday, week off, manual entry, or correction.
- A month locked for payroll.
- A day that already has attendance from another source (a device or a manual entry). The message tells you to contact HR.

An approved WFH day that would otherwise be Present or Late is stored as work from home.

### Where the punch goes

HRMS writes the punch, updates the daily attendance row, refreshes the monthly summary, and writes an audit entry (`attendance.self.check_in` or `attendance.self.check_out`). Daily Attendance and Monthly Attendance then show that day. Payroll reads the monthly attendance summary, not the clock on your screen.

## If you are HR opening your own record

You still get the employee view of yourself: no Employee Setup and no Identity & Access on your own profile. To change your salary, bank, or face enrollment, another authorised HR user opens you from Employee Directory, or you use a role that is allowed to open another person’s record. Do not expect the self-service page to expose staff setup.
