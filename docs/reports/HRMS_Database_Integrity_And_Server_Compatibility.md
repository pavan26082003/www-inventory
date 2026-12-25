# HRMS database integrity and server compatibility

Date: 24 Nov 2026. Local database: `hrms_db` on MySQL 8.0.46. Factor schema used by the application config: `factor_db2`. Production target: MySQL 5.7.44, Factor schema `factor_db1`. PHP 7.4 / CodeIgniter 4.

This work was applied to the main local `hrms_db`. Production was not changed.

## 1. Root cause

`hrms_org_rule_audit_logs` rows 9 and 10 stored `employee_profile_id` 15 and 16. Those attendance profiles are not in `hrms_employee_attendance_profiles` (the table is empty). The foreign key `fk_hrms_org_rule_audit_profile` is already `ON DELETE SET NULL ON UPDATE CASCADE`, so a normal InnoDB delete would have cleared the column.

The orphan rows exist because the profile rows were removed, or the constraint was added, while `FOREIGN_KEY_CHECKS` was off. That is what a phpMyAdmin / dump import does. The application does not delete attendance profiles. `HRMSOrganizationModel::changeProfileStatus()` only updates `status`, then writes the audit row. Create and update write the audit row only after the profile insert or update succeeds.

Importing the dump on MySQL 5.7 with foreign key checks enabled then fails with `#1452` on `fk_hrms_org_rule_audit_profile`, because the child ids 15 and 16 have no parent.

A second import blocker was `fk_hrms_work_location_settings_branch`, which referenced `factor_db2.branches`. That name exists only on this AMPPS machine. The column already stores canonical branch ids (`BH…`). The constraint was not required for the stored values.

Four attendance views also joined `` `factor_db2`.`branches` `` and the dump set `collation_connection` to `utf8mb4_0900_ai_ci`, which MySQL 5.7 does not have. Those views are not selected by `HRMSAttendanceModel` (the names are registered and unused). They were rebuilt so `branch_name` is the stored `branch_id`, with `SQL SECURITY INVOKER`, and the validated export no longer contains `factor_db2`, `DEFINER`, or `utf8mb4_0900_ai_ci`.

## 2. Integrity audit (local `hrms_db` after the data fix)

| Check | Result |
| --- | --- |
| Base tables | 309 |
| Views | 4 |
| Foreign keys | 127, all inside `hrms_db` |
| Same-database foreign key orphans | 0 across every constrained column |
| Cross-database foreign keys | 0 after dropping the work-location constraint |
| Child/parent column type mismatches | none |
| `utf8mb4_0900_*` column collations | none |
| Generated columns | none |
| Tables without a primary key | none |
| Views referencing `factor_db` | 0 after the view rebuild |
| `hrms_daily_attendance.leave_paid_units`, `leave_unpaid_units`, `leave_worked_units` | present |

Operational rows were not deleted to make these checks pass. The only data change is the two audit foreign keys set to NULL.

`hrms_user_roles` has 3 rows locally. Users 3397 (Mounika Kavati) and 3398 (Hetal Nasit) and brand `BR26T46A378J` are not in this local database (56 users, highest id 3368). No local role rows were changed.

## 3. Invalid references found

| Location | Invalid reference | Action |
| --- | --- | --- |
| `hrms_org_rule_audit_logs.id` 9 | `employee_profile_id` 15, action `create`, `new_data_json` 471 characters | set `employee_profile_id` to NULL |
| `hrms_org_rule_audit_logs.id` 10 | `employee_profile_id` 16, action `create`, `new_data_json` 459 characters | set `employee_profile_id` to NULL |
| `hrms_work_location_settings.factor_branch_id` | foreign key to `factor_db2.branches` | constraint dropped; 4 rows kept (`BH268666XV85`, `BH2694RPE5FP`, `BH26DLHS95Z5`, `BH26NDX76FG5`) |

No other foreign-key orphans were found. JSON history on rows 9 and 10 was not rewritten.

## 4. Records corrected locally

- Audit log 9: `employee_profile_id` 15 → NULL. JSON unchanged.
- Audit log 10: `employee_profile_id` 16 → NULL. JSON unchanged.
- Work-location foreign key dropped. All 4 location rows remain.

Before image: `writable/backups/hrms_db_before_integrity_20261124.sql` (14,265,725 bytes). Table counts before the change: `writable/backups/hrms_db_counts_before_20261124.txt`.

## 5. Backend files modified

Employee creation and HR access:

- `app/Services/HRMS/Employees/EmployeeAssignmentScopeService.php`
- `app/Services/HRMS/Employees/EmployeeDigitalAccessService.php`
- `app/Services/HRMS/Employees/EmployeeAccessReverificationService.php`
- `app/Views/Hrms/pages/employees/details.php`
- `API/V1/HRMS/HRMSEmployeesApiController.php`
- `app/Services/HRMS/Authorization/FactorApiV1Client.php`

Schema:

- `database/migrations/apply_hrms_factor_org_cutover.php` (the historical cutover no longer adds the Factor foreign key)

`php -l` reported no syntax errors on the PHP and view files.

## 6. HR employee-creation root cause

Saving an employee called `EmployeeAssignmentScopeService::resolve()`. After Factor identity verification it allowed the actor only when Factor reported a brand owner, or when the primary HRMS role key was `admin`, `brand_admin`, `owner`, `super_admin`, `hr_manager`, or `hrms_admin`.

The HR role in `hrms_roles` is `role_key = hr`. That key was not in the list, so an HR user with `users.create` was rejected with “Only a company owner or branch HR administrator may assign employees.” Digital Access “No HRMS Login” never reached Factor provisioning; the assignment scope check failed first.

The local HR role already has `users.create`, `users.edit`, `users.update`, and `users.view`.

The scope check now uses `EmployeePermissionResolver` intent `directory.create` (`users.create` or `users.manage`) on the active primary role, plus an explicit allow/deny in `hrms_user_permission_overrides`. Factor is still verified first. A branch-scoped user stays locked to `hrms_users.branch_id`. A primary role whose branch is blank or “All branches”, and who has create permission, may pick a Factor-authorized branch. Factor Owner behavior is unchanged. This does not grant Factor Owner, and it does not pass `hrms_admin_local` for module grants.

## 7. HR access on Identity & Access

The access list was Employee and Manager. It now includes **HR Access** (`access_level = hr`) when the actor may assign roles (`roles_permissions.assign_users`), which is the same gate as Manager.

Choosing HR writes local `hrms_user_roles` to role key `hr` and deactivates other active roles for that employee, so permissions do not stack. Factor still stores that module grant as employee access. HR is not sent to Factor as owner or admin. Enabling login still requires the existing Factor identity, membership, and module-grant checks. “No HRMS Login” on the Add Employee form does not call this path.

## 8. Legacy Factor dependencies

Removed from the live schema and from the validated export:

- `fk_hrms_work_location_settings_branch` → `factor_db2.branches`
- `factor_db2` joins inside `hrms_v_daily_attendance`, `hrms_v_attendance_corrections`, `hrms_v_manual_attendance_items`, `hrms_v_monthly_attendance_summaries`

Still present, and left in place:

- PHP reads that use `FactorSchema::name()` from the CodeIgniter default database (`factor_db2` locally, `factor_db1` on the server). Those follow the environment config and were not renamed.
- `factor_branch_id` columns that store the canonical alphanumeric branch id.
- Comments and optional SQL notes under `docs/sql` that mention both schema names. They do not create the foreign key.

Do not point production views at `factor_db2`, and do not point this machine’s views at `factor_db1`. The portable views expose the stored branch id in `branch_name`. Production views that already join `factor_db1` and return a real branch name must not be replaced by the local dump.

## 9. Local export and import test

Validated export: `writable/backups/hrms_db_validated_20261124.sql` (about 14.2 MB).

Imported into a new database `hrms_integrity_test_20261124` with the normal dump (foreign keys created as part of the schema). After import, `fk_hrms_org_rule_audit_profile` was dropped and added again with `FOREIGN_KEY_CHECKS=1`. That add succeeded.

| | Source `hrms_db` | Restored test database |
| --- | --- | --- |
| Base tables | 309 | 309 |
| Views | 4 | 4 |
| Foreign keys | 127 | 127 |
| Tables with a different row count | | 0 |
| Total rows | 23,027 | 23,027 |
| Cross-database foreign keys | 0 | 0 |
| Views containing `factor_db` | 0 | 0 |

`hrms_daily_attendance` restored as 17,055 rows. `hrms_users` 56. `hrms_org_rule_audit_logs` 14. `hrms_work_location_settings` 4. `hrms_payroll_runs` 2. `hrms_payslips` 49. `hrms_employee_statutory_profiles` 54.

MySQL 5.7.44 import was **not executed**. This machine is MySQL 8.0.46. The export was cleaned of `utf8mb4_0900_ai_ci` and `DEFINER` clauses so a 5.7 server can load it, but that load has not been run here. Do not treat this as a 5.7 pass.

The test database can be dropped when it is no longer needed: `DROP DATABASE hrms_integrity_test_20261124;`

## 10. Production recovery

If the server import of `hrms_db (22)(1).sql` stopped while adding constraints, restore the verified pre-import server backup of `hrms_db` before running anything else. Do not finish that import by turning foreign key checks off. Do not replace production with the local dump. Local attendance, employees, salary rows, and payroll runs are not the production data.

After the backup restore, run these on production `hrms_db` only, in order:

1. `docs/sql/hrms_integrity_20261124/01_preflight.sql`
2. `docs/sql/hrms_integrity_20261124/02_orphan_corrections.sql`
3. `docs/sql/hrms_integrity_20261124/03_schema_compatibility.sql`
4. `docs/sql/hrms_integrity_20261124/04_verify.sql`

They are written to be rerunnable. They null missing audit profile ids, drop the Factor-schema foreign key if it is present, and add `fk_hrms_org_rule_audit_profile` only when it is missing and no orphans remain. They do not delete employees, payroll, payslips, or audit rows, and they do not alter Factor.

If preflight shows the audit constraint already exists and the orphan query returns no rows, step 3 will leave the constraint in place.

## 11. What was not verified in a browser

The HR permission change is in the save path, not only in the button label. It was not exercised in the browser: the HRMS screens require an E-Factor session, and MH Enterprises users 3397 and 3398 are not in this local database. The next check on a machine where that company exists:

1. Owner creates an employee with No HRMS Login.
2. An HR user whose primary role includes `users.create` creates an employee with No HRMS Login, on their own branch.
3. An HR user with `users.create` denied in overrides is rejected.
4. HR edit stays inside the authorized branch.
5. A role without `users.create` or `users.manage` cannot create.
6. Identity & Access shows HR Access, and enabling it assigns role key `hr` without making the person a Factor owner.
7. Switching HR back to Employee leaves a single active primary role.
8. A direct POST without `roles_permissions.assign_users` cannot set `access_level` to `hr` or `manager`.
