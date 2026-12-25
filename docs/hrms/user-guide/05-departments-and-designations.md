# Departments and designations

These two pages are the organisation structure. Every employee needs a department and a designation. Create them before you add people.

**Menu:** Employees → Departments, Employees → Designations  
**View:** `departments.view`, `designations.view`  
**Change:** `departments.manage` and the designation manage permissions

Managers can view both lists. HR and Admin can edit them. The Viewer role can view them. Employees cannot.

## Departments

Eyebrow: **Employees / Configuration**. The page maintains department classifications used by employee records.

Tiles: **Total Departments**, **Active Departments** (available for assignment), **Total Employees**, **Avg. Headcount**.

If inactive departments still have active employees, a banner offers **Repair** or **Review only**. Repair is the safe path when people were left behind after a department was switched off.

Search by department, branch, or manager. Filter by branch. There is no status dropdown. The status is on the row.

Columns: Department (name and code), Branch, HOD, Headcount, Status, Actions.

### Add or edit a department

**Add Department** or **Edit Department** when you can manage departments.

| Field | Rule |
|---|---|
| Department Name | Required |
| Department Code | Optional short code |
| Description | Optional |
| Branch | The Factor branch this department belongs to |
| Department HOD | Optional. “No HOD assigned” leaves it empty. The HOD is not the same as each employee’s reporting manager. |
| Status | Active or Inactive |

**Save Department**.

The power button on a row is **Deactivate department** or **Activate department**. Activation asks you to choose:

- **Activate department only**, or
- **Activate department and restore eligible employees**

Both ask for a reason.

### Department details

Click a row to open the department. You see designations in that department and the current employees. When the department is active you can **Assign Employee** and, if you manage designations, **Add Designation**.

## Designations

Eyebrow: **Employees / Master Data**. Browse roles, staffing, and hiring capacity. Open any designation to see who holds it.

Tiles: **Total Designations**, **Active Designations**, **Employees Mapped**, **Open Vacancies**.

Search, filter by department, and filter by the statuses that exist in the data.

Columns: Designation, Department (and “Reports to …” or “Top-level role”), Approved, Current, Joining, Vacancies, Status, Actions.

### Add or edit a designation

| Field | Rule |
|---|---|
| Designation Name | Required |
| Designation Code | Optional |
| Description | Optional |
| Department | Required. A designation belongs to one department. |
| Reports-to Designation | Optional. This is the role hierarchy, not a person’s manager. |
| Approved Headcount | Required. Recruitment uses this capacity when HR opens a job. |
| Status | Active or Inactive |

**Save Designation**. **Deactivate** uses the power button.

The Add Employee form only offers designations for the department you picked. If a job title is missing, add it here first.

## How the three ideas fit

- **Department** is the team or function, optionally with an HOD.
- **Designation** is the role inside that department, with an approved headcount.
- **Reporting manager** is a person on the employee record. Changing a manager is **Change Employment** on the employee, not a field on the department form.

Moving someone between departments or designations is also **Change Employment** → Assignment / promotion / transfer. There is no separate Employee Movements page in the menu. The old hash is sent back to the directory.

## Headcount

The number HR edits in this menu is **Approved Headcount** on the designation. The old standalone Headcount Plan page is not in the Employees menu. Workforce planning for open jobs lives under Recruitment → Hiring. The Hiring board reads approved Employee Master capacity.

## Suggested order for a new company

1. Confirm branches exist in Factor. HRMS lists them. It does not create branches.
2. Add departments, one per function, and set the HOD where you know it.
3. Add designations under each department, with a realistic approved headcount.
4. Add employees and assign department, designation, and reporting manager.
5. When a designation shows vacancies, Recruitment can open a job against that capacity.
