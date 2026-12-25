# Settings

**Menu:** Settings  
**Open:** `settings.view` or `settings.manage`

Company editors (people who can update the company) see company profile, preferences, and system configuration. Everyone else sees their own profile and preferences.

In the current matrix, Admin can edit company settings. HR can view company settings and manage settings, including their own profile and preferences. Manager, Payroll, Employee, and Viewer can edit their own preferences. Employees can also edit their own profile settings. They cannot rename the company.

## Company

Shown when you have company-update permission.

| Field | Notes |
|---|---|
| Company Name | Required. This is the name in the sidebar. |
| Legal Name | The registered name, if it differs. |
| Brand Code | Read-only. It comes from Factor. |
| Email | Company email. |
| Phone | Company phone. |
| Registered Address | The address you want on HR documents. |
| Logo | JPG, PNG, or WEBP, up to 2 MB. |

**Edit**, then **Save Changes** or **Cancel**.

**Branches** on this tab are a read-only list from Factor. To add or close a branch, use **Open Factor Control Center**. HRMS departments hang off those branches. Creating a branch inside HRMS is not available.

## Administrator (your account)

Your photo, first name, last name, display name (required), work email, and mobile.

The role line is read-only and points you to Roles & Permissions. You cannot promote yourself here.

**Edit**, **Save Changes**, **Cancel**.

Changing your display name changes the top bar. It does not change your employee code or designation. Those stay on the employee record, and HR edits them.

## Preferences

- Theme: **Light** or **Dark**. You can also use the switch in the top bar.
- Accent palette, with **Apply Theme** and **Default Palette**.
- Language. The shell supports English, Hindi, Telugu, Tamil, Kannada, and Malayalam.
- Timezone, date format.
- Sound alerts: enable them, pick Default, Soft, Chime, or Silent, and use **Test**.
- Notification toggles: All Notifications, Email Notifications, System Notifications, Weekly Reports.

**Reset** restores the preference defaults. **Save Settings** keeps your choices.

## Documents and policies

Company editors see **Documents & Policies**.

**Add Document**:

| Field | Notes |
|---|---|
| Title | The name employees see. |
| Category | Company Policies, Employee Handbook, HR Guidelines, Leave & Attendance Policies, Workplace Safety, Information Security, Benefits & Reimbursements, or General Company Documents. |
| Version Label | For example 1.0 or April 2026. |
| Effective Date | When it starts to apply. |
| Visibility | All employees, a branch, or a department. |
| Description | Optional. |
| Employee message | Optional note on the employee’s copy. |
| Change summary | What changed in this version. |
| File | PDF or Word, up to 15 MB. |
| Acknowledgement | Tick if the employee must confirm they read it. |

Drafts stay private until you publish. Employees then see the file under My Profile → Company Documents, with **View**, **Download**, and, when required, **I have read and acknowledge this policy**.

**Upload New Version** keeps history. Do not overwrite a published file by editing the old row if people have already acknowledged it. A new version gives you a clean acknowledgement.

## What not to change here

- Shifts, leave, and holidays are Attendance Settings.
- Salary components are Company Payroll Settings.
- Roles are Roles & Permissions.
- Employee department and manager are the employee record.
