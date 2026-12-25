# Roles and permissions

**Menu:** Roles & Permissions  
**Open:** `roles.manage` or `roles_permissions.view`

Admin and HR have the full set in the current matrix: view the page, create and edit roles, disable custom roles, edit the matrix, assign people, set overrides, and read the audit log. Managers, payroll, employees, and viewers do not see the menu unless you grant `roles_permissions.view`.

Access is permission-based. A custom role such as a security or inventory role can open this page if it has the view permission. It does not have to be named Admin.

## The page

Tabs:

| Tab | What it is for | Permission |
|---|---|---|
| Roles | Create and edit role records | Create, edit, and disable keys |
| Permission Matrix | Tick what that role can do | `roles_permissions.assign_permissions` |
| User Access | Set a person’s primary role, and overrides | Assign users, and `roles_permissions.user_overrides` |
| Audit Logs | Who changed access | `roles_permissions.audit.view` |

## System roles

These keys are built in. You cannot rename or delete them. Edit on a system role can change the description and the active flag only. What the role can do is entirely the matrix.

| Key | Name | Purpose |
|---|---|---|
| admin | Admin | Company HRMS administration. New catalogue permissions are attached to Admin. |
| hr | HR | Day-to-day HR operations, including recruitment detail and manual attendance. |
| manager | Manager | Team attendance, requests, exit review, manager cases, and team performance. |
| payroll | Payroll | Monthly register, payslips, and payroll configuration. |
| employee | Employee | Self-service. |
| viewer | Viewer | Read-only across directory, attendance overview, and the payroll workspace, plus their own requests. |

The work each role is expected to do is described in [Getting started and roles](01-getting-started-and-roles.md). The matrix is the enforcement. If you untick `requests.create` on Employee, employees can no longer raise leave.

A Factor company owner is not a seventh HRMS role. The owner is the brand’s current owner in Factor. Give that person the Admin role inside HRMS if they should operate the module. Granting HR Administrator or HR Manager by eFactor user id does not require an employee record, and it does not restore a Factor membership that was revoked.

## Custom roles

**New Role** asks for:

- Role Name
- Description
- Status: Active or Inactive

**Save Role**. The stored key looks like `custom_{company}_{slug}`. You do not type the key.

This company has two active custom roles, both named Inventory, each assigned to one person. One can manage and view departments, send messages, view organisation rules, and view performance. The other is a separate custom role with its own ticks. They are examples of a narrow role, not an Inventory module.

You can **Disable** a custom role only when nobody is actively assigned to it. Move those people to another role first.

## Permission matrix

1. Open **Permission Matrix**.
2. Pick the role.
3. Tick the permissions that match the job. Group names follow the modules: attendance, employees, exit, payroll, recruitment, requests, and the rest.
4. **Save Matrix**.

Give view and manage separately. A manager who should see daily attendance but not rewrite it needs `attendance.daily.view` and not `attendance.daily.manage`.

Permissions that are retired for hidden modules (WorkHive, the old Appraisals menu, the old talent keys) are marked inactive. Do not hunt for them. Recruitment uses `recruitment.view` and `recruitment.manage`, plus the finer recruitment keys HR already has.

## Assign a person

1. Open **User Access**.
2. Find the employee. They need a linked identity if they are going to sign in. Assigning a role to a person with no Factor link does not create a login.
3. Set the primary role.
4. Save.

One primary role is the normal pattern. The effective role prefers an HR or admin assignment over a leftover employee primary, so a person who was an employee and is now HR is treated as HR.

## Overrides

Overrides change one person without editing the role everyone else uses.

For each permission choose:

- **Inherit** — follow the role
- **Allow** — this person can, even if the role cannot
- **Deny** — this person cannot, even if the role can

**Save Overrides**.

Use Deny when one HR user must not see payroll, or Allow when one employee must view a single extra report. Do not build a one-off job entirely out of overrides. Create a custom role if several people need the same exception.

## Audit

**Audit Logs** lists the date, the actor, the action, the target, and a note. Read it when someone reports a menu that appeared or disappeared. Pair it with Admin Activity Logs if the logs menu is enabled on the server.

## A safe change

1. Decide the job in words (“this person runs payroll and can view employees, and cannot see recruitment”).
2. If a system role already matches, assign that role.
3. If it is narrower, create a custom role and tick only those permissions.
4. Assign one person and ask them to sign out and back in.
5. Confirm the sidebar matches the job before you assign the rest of the team.
6. Check Audit Logs if the result is wrong.

Removing a permission does not delete historical records. A payroll user who loses `payroll.process` can no longer calculate a month. The months they already finalized stay in History for whoever still has access.

## Menus that need more than a permission

Some items stay hidden even after you grant the key:

- **My Profile** in the sidebar is for people who cannot open Employee Directory. Directory users open their record from the account menu.
- **My Exit** also needs a visible exit case or a pending acknowledgement.
- **Employee Relations** for an employee also needs a statement request or an unacknowledged warning.
- **My Field Work** also needs a field profile or an assigned visit.
- **Logs & Monitoring** also needs `HRMS_SHOW_LOGS_MONITORING` on the server.

Granting `exit.self.view` to every employee is already how the employee role is set up. The menu still stays quiet until there is a case.
