# HRMS user guide

This guide describes how people work in the live HRMS module: what each screen is for, which role does the work, and how a record moves from one step to the next.

It was written from the current HRMS screens, permissions, and workflows on 8 December 2026. Menu names match the sidebar. If a screen is hidden for you, your role does not include that permission. An administrator can grant it under **Roles & Permissions**.

## How to read this set

Start with [Getting started and roles](01-getting-started-and-roles.md). Then open the guide for the work you do.

| Guide | Who it is for |
|---|---|
| [Getting started and roles](01-getting-started-and-roles.md) | Everyone. Sign-in, the shell, and what each role is responsible for. |
| [Dashboard](02-dashboard.md) | Everyone. What the home page shows for an employee, manager, HR, payroll, and admin. |
| [My Profile and self attendance](03-my-profile-and-self-attendance.md) | Employees. Your own record, company documents, and Check In / Check Out. |
| [Employee Directory](04-employee-directory.md) | HR and admins. Find people, add an employee, open the full record. |
| [Departments and designations](05-departments-and-designations.md) | HR and admins. The organisation structure employees are assigned to. |
| [Attendance](06-attendance.md) | HR, managers, and payroll. Daily and monthly registers, manual entry, workbench, settings, face enrollment. |
| [Field Operations](07-field-operations.md) | Field employees and the people who assign and review field work. |
| [Logs and monitoring](08-logs-and-monitoring.md) | Admins, only when the logs menu is switched on. |
| [Payroll](09-payroll.md) | Payroll and HR. Calculate a month, lock it, record payment, release payslips. |
| [Requests](10-requests.md) | Everyone who raises leave, overtime, WFH, corrections, or other requests, and the people who review them. |
| [Recruitment and careers](11-recruitment-and-careers.md) | Recruiters and HR, plus every employee who looks at internal jobs. |
| [Exit Management](12-exit-management.md) | Employees who resign, managers, and HR who run offboarding. |
| [Employee Relations](13-employee-relations.md) | HR who handle workplace concerns, and employees who have a statement or warning to act on. |
| [Performance](14-performance.md) | Employees, managers, and HR. KRAs, KPIs, appraisals, and recommendations. |
| [Messages](15-messages.md) | Everyone. Direct messages, groups, and announcements. |
| [Settings](16-settings.md) | Company editors and anyone changing their own preferences. |
| [Roles and permissions](17-roles-and-permissions.md) | Admins and HR who grant access. |

## How access works

HRMS does not show a screen because of a job title alone. The sidebar checks permissions on the signed-in person.

- The company **Owner** in Factor is the company owner. HRMS still gives that person an HRMS role.
- System roles are **Admin**, **HR**, **Manager**, **Payroll**, **Employee**, and **Viewer**.
- A company can add custom roles. The current company has two custom roles named Inventory. Their access is only what was ticked on the matrix.
- A person can have one primary role plus **Allow** or **Deny** overrides. Deny wins for that person without changing the role for everyone else.
- **My Profile** is in the sidebar for people who cannot open Employee Directory. People who can open the directory still reach their own record from the account menu.

## What is not in the sidebar today

These areas exist in the product history and are turned off in the live menu:

- **WorkHive** and **Performance Rules** are hidden while appraisals run through **Performance**.
- The older **Appraisals** menu (Appraisal Dashboard, My Appraisal, Team Appraisals, Appraisal Setup, Review & Finalize) is hidden. Use **Performance**.
- **Logs & Monitoring** stays hidden unless the server setting `HRMS_SHOW_LOGS_MONITORING` is true.
- Standalone pages for Employee Movements, Employee Configuration, and Headcount Plan are redirected. Those jobs are done on the employee record, Departments, Designations, and Recruitment.

## A normal working day, by role

**Employee.** Open Dashboard, check today’s attendance, use Self Attendance on My Profile when you are eligible, raise a request when you need leave or a correction, read Messages and company documents, update KPI progress, and refer a job from Careers when the program is open.

**Manager.** Review your team on Dashboard, approve or return requests that land with you, review team attendance, complete team KPIs and appraisals, review field work and claims if you run field work, and take a resignation into Exit when you are the assigned reviewer.

**HR.** Keep the directory, departments, and designations current. Set attendance rules. Review the Attendance Workbench. Run recruitment through to joining. Take resignations and workplace concerns into Exit and Employee Relations. Support payroll readiness on each employee record.

**Payroll.** Confirm monthly attendance is ready, calculate the payroll month, finalize it, record that payment happened outside HRMS, then generate and release payslips.

**Admin.** Same operational reach as HR for most modules, plus company settings, the permission matrix, and new roles.

**Viewer.** Read the directory, departments, designations, and the payroll workspace. Submit your own requests. You do not process payroll or edit employee records.
