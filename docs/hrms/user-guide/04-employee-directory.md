# Employee Directory

**Menu:** Employees → Employee Directory  
**Permission to open:** `users.view`  
**Permission to add:** `users.create`  
**Permission to edit:** `users.update` (legacy `users.edit` still counts)  
**Permission to deactivate:** `users.delete` or the lifecycle rights the screen checks

Normal employees do not see this menu. They use My Profile.

The page title is **Employee Directory**. The subtitle is: find employees, review core employment information, and open the employee record.

## The list

Summary tiles, which also filter the list:

- **Total Employees**
- **Active Employees**
- **Inactive Employees**
- **Field / WFH**

Filters:

- Search by name, code, email, department, designation, manager, GRID ID, or Factor ID (identity search only when you may view identity)
- Branch, department, designation
- Status: Active, Inactive, Blocked, Resigned, Terminated, Retired
- Work mode: Office / On-site, Work From Home, Field, Hybrid, or the combined Field / WFH / Hybrid view
- Identity: Verified or Not linked
- **Clear**, and on a phone a **Filters** control

Columns: Employee (name and work email), Code, Department, Designation, Reporting Manager, Branch, Work Mode, Status, Identity, Actions.

**Identity** shows **Verified** when the Factor link is linked or verified, and **Not linked** when there is no link. Without identity permission the cell is blank.

## Row actions

- Click the row, **Open Profile**, or **View Profile** to open Employee Details.
- **Edit Employee** opens the same record in the edit section, if you can edit.
- **Attendance Setup** opens the attendance section of the record.
- **Make Inactive** asks for a reason. This changes HRMS employment status only. Factor identity and other application grants are not deleted.
- **Reactivate** is available for Inactive or Blocked people, with a reason, if you have lifecycle rights.

Header actions:

- **Reload** for everyone who can open the list.
- **Export** if your scope is wider than yourself.
- **Import** if you can create employees and you are an employee digital admin.
- **Add Employee** if you can create.

## Add an employee

Open **Add Employee**. The form says: create the employment record first. eFactor identity and HRMS access are optional.

1. **Personal Information.** First name (required), last name, work email, mobile, employee code (leave blank to auto-assign), joining date (required).
2. **Employment Details.** Primary branch (locked to your authorised branch unless your role may choose), department (required), designation (required, and only designations in that department), employment type (Full Time, Part Time, Contract, Intern, Consultant), status (Active or Inactive), reporting manager (optional).
3. **Attendance.** New people start as Office / On-site. Change Work From Home, Field, or Hybrid later under Employment → Attendance & Work Schedule. A temporary WFH day is an approved request. It does not rewrite the permanent mode.
4. **eFactor Identity (optional).**
   - **No HRMS Login** — the person exists in HR and cannot sign in.
   - **Link Existing E-Factor Account** — enter user id, email, or mobile, then **Verify Identity**. You can tick **Enable Employee Self-Service** after the identity is verified.
   - **Send Registration Invitation** — uses the work email and mobile and points the person at the eFactor app. Access stays off until the new identity is verified and linked.

Choose **Create Employee**. Bank, payroll, documents, and login are later setup. They are not required to save the person. If you submit the same create twice, HRMS tells you the employee was already created.

Before the first employee, create at least one department and one designation. If those lists are empty, the directory links you to **Open Departments** and **Open Designations**.

## Import and export

**Import** is labelled **Employee Transfer**. Use CSV or XLSX, up to 5 MB and 5,000 rows.

1. **Download Template**.
2. **Preview File**.
3. Fix rows if needed. **Download Errors** when the preview reports them.
4. **Confirm Valid Rows**.

Identity and HRMS access stay off on imported rows. You link login afterwards, one person at a time. Recent imports stay on the drawer so you can see what already landed.

**Export** offers **Current filters**, **All active employees**, or **All employees**, then **Download CSV**. Bank accounts, identity numbers, salary, and documents are left out of the file.

## The employee record (someone else)

Open a row to see **Employee Details**. The hero shows the name, code, designation, department, status, work mode, and, when you may see it, identity and HRMS access.

| Tab | When it shows | What you do |
|---|---|---|
| Overview | Always | Snapshot, setup progress, key people, shortcuts into attendance, leave, appraisal, cases, and payroll. |
| Employment | Always | Read assignment. **Change Employment** when you are allowed. Attendance schedule and **Change Attendance Mode** when you manage attendance. |
| Employee Setup | You can see documents, bank, statutory, or salary, and this is not your own profile | Documents, bank, statutory, salary, payroll readiness. |
| Identity & Access | You can see identity or access, and this is not your own profile | Link Factor and turn on HRMS login. |
| HR Insights | You can see attendance, appraisal, payroll, or employee-relations insight | Read those summaries. |
| Attendance & Face | Not your own profile, and you can see attendance or edit the person | Register the person for attendance and enroll a face. |
| Activity | Not your own profile, and you can view audit | Recent Employee Master changes. |

Own-profile behaviour is in the My Profile guide. Do not use your own profile to administer yourself.

### Change employment

**Change Employment** asks what you want to change:

- **Basic details**
- **Assignment / promotion / transfer** — Promotion, Transfer, Department Change, Designation Change, or Reporting Manager Change. Applied with today’s date.
- **Make inactive**
- **Reactivate**

Exit status is owned by Exit Management. Do not set Resigned or Terminated from this drawer as a substitute for an exit case.

### Employee Setup

The tab manages four sections, in order:

1. **Documents.** Personal and employment documents tied to the verified Factor identity. Actions: **Upload Document**, **Replace**, **Verify**, **Reject**, **Archive**. Documents need a linked identity before they count as ready.
2. **Bank Details.** **Add Bank Account**. Bank also needs a linked identity. Missing bank warns payroll. It does not block a salary draft. It does block **Confirm Payment** later.
3. **Statutory & Tax.** Provident Fund (applicability, UAN, PF member id, enrollment date, EPS), ESI, Professional Tax and LWF, and income tax (PAN, New or Old regime, financial year). Save as **draft**, **Pending information**, **Needs review**, or **Ready**. Company contribution rates stay in payroll settings, not on this form. Viewers see a masked note.
4. **Salary Structure.** Monthly CTC, gross, component table, optional template, **Save draft** or **Activate**, effective-from date. Employer contributions are not deducted from the employee’s net. A completed setup does not mean the month has been paid.

**Payroll readiness** sits beside that work. It checks employment details, identity, documents, payroll bank destination, bank verification, statutory information, an active salary, and the payroll period. Words you will see: Ready, Missing, Needs Review, Not Applicable, and severity Blocking or Warning. This card is separate from the four-section setup count.

### Identity and access

1. **E-Factor Identity.** Find by GRID ID, email, mobile, or user id. **Find Account**, then **Confirm Link**. Or **Send Invitation**. **Change Linked Account** replaces the link. Ask before you replace a person who already signs in.
2. **HRMS Access.** Levels are **Employee Access**, **HR Access**, and **Manager Access**. The checklist is Factor identity, company membership, HRMS module authorisation, and local HRMS login. **Approve & Enable** when the checklist is complete.
3. **Sync GRID IDs** appears only when manual GRID sync is enabled.

### Attendance and face

This tab links the person to attendance and stores one biometric photograph and its descriptor.

- **Enroll Face** or **Replace Face** after the consent line: you confirm the employee was informed and agreed.
- **Test Recognition** checks the enrolled face only. It does not punch attendance.
- **Revoke enrollment** removes it.
- **Register Employee** / **Sync Employee** prepares them for a device. Ready to punch needs active employment, registration, and an enrolled face. Those three are separate steps.

Employees do not enroll themselves.

## Status you should trust

| Status | Meaning for day-to-day work |
|---|---|
| Active | The person is employed and can be assigned work, attendance, and payroll. |
| Inactive | HR turned the HRMS record off. Login grants are not automatically deleted in Factor. |
| Blocked | Access is blocked. Reactivate from the directory if that was a mistake. |
| Resigned, Terminated, Retired | Separation statuses. Prefer Exit Management so the last working day, clearance, and final pay stay consistent. |
