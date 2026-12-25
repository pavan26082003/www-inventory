# Getting started and roles

HRMS is the people system for one company. You sign in through the company identity (eFactor / Factor). HRMS then loads the employee linked to that identity and shows only the menus that identity is allowed to use.

## The shell

After sign-in you land in the HRMS shell:

- **Sidebar.** Modules you are allowed to open. Groups such as Employees, Attendance, and Recruitment expand to show their pages.
- **Search.** The top search finds employees by name, code, email, or id when you are allowed to see other people.
- **Date and time.** The clock in the top bar is the current time on this device.
- **Theme.** The sun/moon control switches light and dark. Your choice is kept in Preferences.
- **Notifications.** The bell opens items that need you, such as requests, documents, and announcements.
- **Account chip.** Your name and role. Open it for My Profile and the shortcuts for your audience (attendance, requests, payroll, and similar).
- **Phone.** The menu collapses behind the menu button. On your own profile, sections become a list you open one at a time.

Pages open inside the shell. The address hash matches the menu, for example `#employee-list` or `#payroll`.

## System roles

These six roles are built in. They cannot be renamed or deleted. An administrator can still change the permission ticks, and can add a custom role when a team needs a narrower job.

Counts below are the active assignments in this company at the time the guide was written. They change as people are hired and roles are reassigned.

| Role | What this person is here to do | Active people |
|---|---|---|
| Admin | Run the company HRMS: people, rules, payroll oversight, access, and settings. | 1 |
| HR | Operate day-to-day HR: directory, attendance decisions, recruitment, exit, employee relations, and payroll support. | 11 |
| Manager | Look after a team: attendance visibility, requests, performance, and the exit or relations cases assigned to them. | 1 |
| Payroll | Run the monthly payroll register, payslips, and payroll configuration. | 1 |
| Employee | Use self-service: own profile, attendance punch, requests, messages, performance progress, careers. | 67 |
| Viewer | Read shared HR information and raise their own requests. | 0 in active assignments |

Two custom roles, both named **Inventory**, are active for one person each. They are not a separate Inventory product. They only receive the permissions saved on their matrix (department maintenance, messages, a view of organisation rules or performance, depending on which role).

### Admin

Full operational access across the live modules: dashboard, employees (including create, edit, deactivate, bank, documents, statutory, salary), departments and designations, attendance (daily, corrections, face enrollment, settings), field operations, exit, employee relations, payroll (view, process, approve, payslips, ERP-related keys), performance, recruitment, requests, messages and announcements, settings, and the full roles matrix.

Admin does not automatically see **My Field Work**. That item appears when the person is a field agent or has field work assigned to them.

### HR

HR matches Admin on employees, attendance (and also manual attendance), organisation rules, exit, employee relations, payroll, performance, requests, and roles. HR also holds the detailed recruitment permissions: jobs and candidates, interviews, offers, onboarding, careers page, and setup.

Use HR for the people who maintain records every day. Keep company-owner duties and brand-wide Factor control with Admin or the Factor owner.

### Manager

A manager can:

- Open the dashboard for their team.
- View employees, departments, and designations. They do not add or edit the master lists unless you grant that.
- View daily and monthly attendance, download attendance reports, and open the corrections queue in view mode.
- Submit requests, and manage the request inbox they are responsible for.
- Review team exit cases and take an assigned resignation into Exit Management.
- Open the manager queue in Employee Relations and create a manager-initiated case.
- Run team performance: objectives, verification, reviews, and recommendations.
- Send messages and post announcements.

A manager does not process payroll, change salary, or enroll faces unless those permissions are added.

The dashboard calls this audience **My Team** when the person has active direct reports. A department head with an active department is treated as **Department Overview**.

### Payroll

Payroll can:

- Open the dashboard.
- View employees (not create or edit them).
- View daily attendance, manage and view the monthly attendance register, and download attendance reports.
- Open the payroll workspace, process a run, manage payslips, salary configuration access, and the payroll ERP handoff keys.
- Send messages and submit their own requests.

Payroll does not recruit, run exit cases, or change roles.

### Employee

An employee can:

- Open the dashboard and **My Profile** (the directory stays hidden).
- Submit and view their own requests.
- Check in and check out from Self Attendance when today’s eligibility allows it. That action does not need a separate attendance-menu permission.
- View their own performance and update KPI progress.
- Send and read messages.
- Open Careers.
- Change their own preferences and profile settings.
- Start a resignation, and open Employee Relations self-service, only when the product has a governed reason to show those menus (see those guides).

An employee does not see other people’s salary, bank details, or documents. They do not enroll their own face. Released payslips can still appear on their dashboard.

### Viewer

A viewer can open the dashboard, employee directory, departments, designations, attendance overview, and the payroll workspace in view form. They can message and submit a request. They cannot process payroll or edit employees.

## How a person’s menu is chosen

1. Factor confirms who you are.
2. HRMS finds the linked `hrms_users` row and the primary role.
3. Permissions come from that role, then from any personal Allow or Deny overrides.
4. The sidebar draws only the items those permissions unlock.
5. Some items also need a live situation, not just a permission:
   - **My Exit** appears when you have a visible exit case or a pending exit acknowledgement.
   - **Employee Relations** for a normal employee appears when you owe a statement or a warning acknowledgement.
   - **Field Operations → My Work** appears when you are a field agent or you have assigned field work.
   - **Logs & Monitoring** appears only when the server flag is on and you have a log permission.

## What each role should do first

**New employee.** Open My Profile and confirm your name, department, and manager. Read Company Documents and acknowledge policies that ask for it. On a working day, use Self Attendance if the status says you can check in.

**New manager.** Open Dashboard and confirm your direct reports. Open Requests and clear anything pending with you. Open Team Performance and see who has KPIs waiting.

**New HR user.** Open Employee Directory and confirm you can search the company. Open Attendance Settings and read the company schedule before changing it. Open Roles & Permissions only when you are assigning access.

**New payroll user.** Open Monthly Attendance for the open month and look for “Needs review”. Open Payroll only after salary and attendance are ready. See the Payroll guide for the exact lock rules.

## Language and time

The account area can switch the interface among English, Hindi, Telugu, Tamil, Kannada, and Malayalam. Company time used for greetings and attendance dates follows the company timezone (Asia/Kolkata unless settings say otherwise). The clock on Self Attendance uses the time on your device, and the punch itself is stored by HRMS.
