# HRMS developer handbook

Written from the live codebase on 14 December 2026. This is the handoff for a developer who needs the whole HRMS module: what it is, how a request moves, where the code lives, how the modules connect, and what must not be broken.

Business screen behaviour is also written, in shorter form, in `docs/hrms/user-guide/`. This file is the engineering map. When the two disagree, trust the current code under the paths named here.

Do not treat `writable/package_stage/`, `writable/retired/`, `writable/backup/`, or `app_19-05-26/` as the running application. Those are archives and snapshots. The running module is the tree described in [Directory map](#directory-map).

---

## 1. What this product is

HRMS is the people system inside the larger eFactor / Factor ERP. It is not a separate website and it is not a separate login product.

One company (a Factor **brand**) uses it to:

- keep the employee master, departments, and designations
- record attendance from devices, a face terminal, or the employee’s own phone
- raise and decide requests (leave, overtime, corrections, resignation, workplace concerns, and similar)
- hire through recruitment and public careers, then onboard into the employee master
- run monthly payroll from salary setup plus approved attendance
- run performance (KRAs, KPIs, appraisals)
- assign field work and review expense claims
- message people inside the company
- run exit (resignation through settlement) and employee relations
- grant who can see and do each of those jobs

The signed-in person always comes from Factor. HRMS then finds the linked `hrms_users` row and shows only the menus that person’s permissions allow.

Entry URL for the admin shell:

```text
/hrms/admin
```

On this AMPPS install the site root is `C:\Program Files\Ampps\www`, so a local browser opens that path on the AMPPS host (typically `http://localhost/hrms/admin` when the virtual host points at this folder).

Public hiring pages do not use the admin shell. They live under `/hrms/public/recruitment/...`.

---

## 2. Technology you must keep

| Constraint | What it means |
|---|---|
| PHP **7.4.33** | No PHP 8-only syntax: no `match`, no constructor property promotion, no named arguments, no union types, no `str_contains`, no nullsafe `?->` in new code. Existing files that already use a newer feature should not be copied as a pattern. |
| CodeIgniter 4 | Controllers, views, and the router. Models often use raw `mysqli` or the CI query builder on a dedicated connection, not the default CI group. |
| MySQL 5.7 and 8 | Collation must stay `utf8mb4_unicode_ci`. Session timezone is `+05:30` (Asia/Kolkata). A mix of `utf8mb4_general_ci`, `utf8mb4_unicode_ci`, and MySQL 8 `utf8mb4_0900_ai_ci` breaks date comparisons. |
| Server-rendered PHP views | Pages are PHP partials injected into one shell. |
| Vanilla JavaScript | `fetch()`, no React, Vue, Angular, Tailwind, TypeScript, or a Node build. |
| Lucide icons, Google Outfit | UI language of the ERP. Tokens are `--ems-*`. See `.cursor/rules/erp-ui-design-brain.mdc` before changing a screen. |

Frontend permission checks only hide buttons. The server permission check is the one that counts.

---

## 3. Architecture

### 3.1 One shell, many partials

HRMS admin is a single-page shell, not a set of full page reloads.

```text
Browser
  → GET /hrms/admin
  → HRMSController::index()
  → app/Views/Hrms/index.php          (sidebar, top bar, empty content area)
  → HRMS_Assets/js/hrms.js            (hash router)

User clicks a menu item
  → location hash changes, for example #employee-list
  → hrms.js looks up the route table
  → GET /hrms/admin/page/{partial}
  → a controller returns an HTML fragment
  → hrms.js injects it into #appContent and runs the fragment’s scripts
  → the fragment’s own JS calls JSON endpoints under /hrms/admin/... or /api/v1/hrms/...
```

`HRMS_Assets/js/hrms.js` owns the route table (`dashboard`, `employee-list`, `payroll`, and the rest) and `fetchPartial()`. The page URL is:

```text
/hrms/admin/page/{partial}
```

resolved by `getPageEndpoint()` from `window.HRMS_ADMIN.endpoints.page`.

Concrete page routes are registered in `app/Config/HRMS_Routes.php` **before** this fallback:

```text
$routes->get('hrms/admin/page/(:segment)', 'HRMS\HRMSController::page/$1');
```

If you add a page, register its route above that fallback. A route registered after it never runs.

Hash keys that are not HRMS routes (`#close`, Leaflet popup links, and similar) are ignored on purpose so the map widgets do not navigate the shell.

### 3.2 Layers

```text
app/Views/Hrms/                  HTML shell and page partials
HRMS_Assets/js and css           Shell router and module screens
app/Config/HRMS_Routes.php       Every HRMS URL
app/Controllers/HRMS/            Shell, login bridge, a few page actions
API/V1/HRMS/                     Almost all page HTML and JSON
app/Services/HRMS/               Rules, workflows, integrations
app/Models/HRMS/                 SQL and table access
Config/HRMS_Database.php         hrms_db
Config/Attendance_Database.php   attendance_db
Config/ERP_Database.php          erp_db
Config/Database.php default      Factor schema (local name factor_db2)
```

Autoload (`app/Config/Autoload.php`):

```text
Api\   →  {project}/API/
APIs\  →  {project}/API/
```

So `\Api\V1\HRMS\HRMSEmployeesApiController` is the file `API/V1/HRMS/HRMSEmployeesApiController.php`. On Linux the folder name is `API` (uppercase). Do not create a second `api/` or `Api/` directory.

`app/Config/Routes.php` loads `app/Config/HRMS_Routes.php` after DMS routes and before Inventory, Finance, and ERP routes.

### 3.3 Request path for a signed-in action

```text
1. Factor session
   Security_Controller (parent of HRMSBaseController) requires the main-site login,
   except the shell entry pages and the external attendance APIs.

2. Bridge
   HRMSBaseController maps the Factor user id to hrms_users.
   Match is on hrms_users.factor_user_id or hrms_users.external_user_id.
   Those are not hrms_users.id. Never treat the three ids as the same number.

3. Context
   Brand, branch, role, and permissions are loaded once and reused for AJAX.
   ERP module access is required (hrmsRequireErpAccess = true).
   If Factor says this person cannot open HRMS, the shell does not open.

4. Permission
   The controller calls a require* permission check.
   A missing permission returns 403 for AJAX, or the access-denied page for HTML.

5. Brand scope
   Queries are limited to the current brand. Cross-brand rows must not leak.

6. Write
   The model or service writes hrms_db, and attendance_db when the action is a punch,
   face template, or device event. Factor tables are read for identity and organisation.
   They are not the store for leave, payroll, or cases.
```

Entry pages (`/hrms/admin` and `/hrms/admin/companies`) render their own sign-in state. Every other HRMS route keeps the Factor sign-in redirect.

Development-only behaviour in `HRMSBaseController`:

- `$hrmsDevelopmentMode` is false in committed code.
- A local loopback request may use the URL bridge only while CodeIgniter `ENVIRONMENT` is development.
- There is a commented historical demo user (`external_user_id` 177). Do not turn that fallback on for a shared or production server.

### 3.4 Two brand ids

The shell passes both:

| Field | Meaning |
|---|---|
| `erp_brand_id` | Access scope. Which company Factor says this login may enter. |
| `hrms_brand_id` / `brand_id` | Operational scope. Which company’s HR rows are read and written. |

`FactorOrganizationKey` normalises those ids. Do not invent a third brand key.

Branches and brands are **not** stored as HRMS-owned masters. `HRMSBaseModel` qualifies them as `{factorSchema}.brands` and `{factorSchema}.branches`. The schema name is whatever `app/Config/Database.php` default group uses. Locally that database is `factor_db2`. Production sets its own name in that same default group. There is no hardcoded fallback schema.

---

## 4. Databases

HRMS talks to several MySQL schemas on the same server. Pick the connection class that owns the table. Do not open a second ad-hoc connection.

| Schema | Connection | What lives there |
|---|---|---|
| `factor_db2` (local default group) | `Config\Database::connect()` | Factor users, brands, branches, module access. HRMS reads this. It does not own the login. |
| `hrms_db` | `Config\HRMS_Database` | Employees, roles, requests, payroll, recruitment, exit, performance, messages history, field operations, and the rest of HR operations. |
| `attendance_db` | `Config\Attendance_Database` | Device employees, punches, face templates, device credentials. Separate from `hrms_db` on purpose. |
| `erp_db` | `Config\ERP_Database` | Portal identity reads that `HRMSPortalModel` still performs, and the payroll-to-Finance handoff tables. |
| `messaging_db` | CI group in `Database.php` | Shared messaging product. HRMS chat also persists in `hrms_db`. |
| `procurement_db` | CI group in `Database.php` | Not an HRMS store. Leave it alone when changing HR. |

Local defaults (AMPPS), overridable for `hrms_db` and `erp_db` by environment variables:

| | Host | Database | User |
|---|---|---|---|
| HRMS | `127.0.0.1:3306` | `hrms_db` | `HRMS_DB_USERNAME` / `HRMS_DB_PASSWORD` (code default `root`) |
| ERP | `127.0.0.1:3306` | `erp_db` | `ERP_DB_*` |
| Factor | `localhost` | `factor_db2` | CI default group |
| Attendance | `127.0.0.1:3306` | `attendance_db` | Constants inside `Attendance_Database.php` (no env override in that file today) |

Charset and collation on HRMS and attendance connections: `utf8mb4` / `utf8mb4_unicode_ci`. Timezone: `+05:30`.

`HRMS_Database` keeps the mysqli handle in a function-static slot, not a class-static shared across Apache threads. Do not “simplify” that. A class-static mysqli on this host blocks the next request.

Core HRMS tables named by `HRMSBaseModel`:

| Key | Table |
|---|---|
| users | `hrms_users` |
| departments | `hrms_departments` |
| designations | `hrms_designations` |
| roles | `hrms_roles` |
| permissions | `hrms_permissions` |
| role_permissions | `hrms_role_permissions` |
| user_roles | `hrms_user_roles` |
| audit_logs | `hrms_audit_logs` |
| brands | `{factorSchema}.brands` |
| branches | `{factorSchema}.branches` |

Other modules add their own tables (attendance, payroll, recruitment, exit, performance, field operations, messages). Look at the model for that module before assuming a name. There is no single migration folder that creates the whole schema. SQL that must be applied by hand lives under `docs/sql/`.

`HRMSPortalModel` is the HRMS-owned copy of the portal lookups HR used to take from `app/Models/ERP`. It still reads ERP tables through `ERP_Database`. Do not point HRMS models back at `app/Models/ERP/*`. Other products (ERP profile, project management) still use those ERP models. Do not delete them.

---

## 5. Identity, roles, and permissions

### 5.1 Sign-in

1. The person signs in on Factor.
2. HRMS loads `hrms_users` for that Factor user.
3. The primary role is read from `hrms_user_roles`.
4. Permission keys come from the role (`hrms_role_permissions`).
5. Personal Allow / Deny rows override the role. **Deny wins** for that person only.
6. The sidebar in `app/Views/Hrms/index.php` draws only the items those keys unlock.
7. Some items also need a live fact, not just a key: an active field profile, an open exit case, a warning waiting for acknowledgement, or the server flag for logs.

A job title on the employee record does not open a menu. The permission key does.

System roles (built in, not renamed or deleted): **Admin**, **HR**, **Manager**, **Payroll**, **Employee**, **Viewer**. A company may add custom roles. Custom roles receive only the ticks saved on their matrix.

`*` in the permission list means every key.

Recruitment does not use the raw key list alone. The shell calls `RecruitmentPermissionResolver::can()` with intents such as `jobs.view` and `onboarding.view`.

### 5.2 What each role is for

| Role | Job |
|---|---|
| Admin | Company HRMS: people, rules, payroll oversight, settings, the permission matrix. Does not automatically get **My Field Work**. |
| HR | Day-to-day HR: directory, attendance decisions, recruitment, exit, employee relations, payroll support. |
| Manager | Own team: dashboard, requests assigned to them, team attendance, team performance, assigned exit and relations work. Does not process payroll or change salary unless those keys are added. |
| Payroll | Monthly register, payslips, salary configuration access, payroll ERP keys. Does not recruit, run exit, or change roles. |
| Employee | Own profile, self attendance when eligible, own requests, messages, own KPIs, careers. Does not see other people’s salary, bank, or documents. |
| Viewer | Read shared HR information and raise own requests. Does not process payroll or edit employees. |

Audience labels on the dashboard (My Team, Department Overview, and so on) come from direct reports and department-head data, not from the role name string.

### 5.3 High-risk keys

Keep these exact. Do not replace them with “is admin”:

- salary, bank, statutory, and employee deactivate
- payroll process and the Finance handoff
- face enroll and device credential rotate/revoke
- exit settlement and case complete
- employee-relations warnings and case decisions
- performance settings and score changes
- role matrix edits

The matrix UI is **Roles & Permissions** (`#roles-permissions`), backed by `API/V1/HRMS/HRMSRolesApiController.php` and `app/Models/HRMS/HRMSRolesModel.php`.

---

## 6. Directory map

```text
C:\Program Files\Ampps\www\
  app\Config\HRMS_Routes.php          All HRMS routes
  app\Config\HRMS_Database.php        hrms_db
  app\Config\Attendance_Database.php  attendance_db
  app\Config\HRMS_AttendanceDatabase.php   Deprecated proxy. Call Attendance_Database.
  app\Config\ERP_Database.php         erp_db
  app\Config\Database.php             Factor default group, messaging_db, procurement_db
  app\Config\HRMS_Storage.php         File root
  app\Config\HRMS_Attendance.php      Attendance feature flags
  app\Config\HRMS_AttendanceIntegration.php
  app\Config\HRMS_MessagingRealtime.php
  app\Config\HRMS_PayrollClearRun.php
  app\Config\HRMS_Diagnostics.php
  app\Config\HrmsFinance.php          Payroll → Finance bridge
  app\Config\HRMSRecruitmentEmail.php Recruitment SMTP (secret; do not copy passwords into docs or chat)
  app\Config\HRMSFaceTest.php
  app\Config\Messaging\Routes.php     Shared messaging routes, loaded at the bottom of HRMS_Routes.php

  app\Controllers\HRMS\HRMSBaseController.php    Login bridge, context, permission helpers
  app\Controllers\HRMS\HRMSController.php        Shell, companies, GRID sync, generic page()
  app\Controllers\HRMS\Performance\PerformanceController.php   Performance HTML pages

  API\V1\HRMS\                        JSON and most HTML partials (see module map)

  app\Models\HRMS\                    SQL
  app\Services\HRMS\                  Workflows
  app\Views\Hrms\index.php            Shell
  app\Views\Hrms\pages\               Partials
  app\Views\Hrms\public\              Public careers and offer pages

  HRMS_Assets\js\hrms.js              Shell router
  HRMS_Assets\js\                     Module scripts
  HRMS_Assets\css\                    Module styles, hrms-tokens.css

  files\                              Uploaded documents, face images, resumes (not source code)
  docs\hrms\                          This handbook, user guide, attendance contracts
  docs\sql\                           Hand-applied SQL
  tests\hrms\                         Offline PHP checks where present
  writable\                           Logs, cache, archives. Not the application.
```

`app/Controllers/HRMS/` is small on purpose. New JSON belongs in `API/V1/HRMS/{Module}/`, new rules in `app/Services/HRMS/{Module}/`, new SQL in `app/Models/HRMS/{Module}/`.

---

## 7. How the shell decides the menu

Source of truth for visibility: `app/Views/Hrms/index.php`.

Source of truth for which partial loads: the route object in `HRMS_Assets/js/hrms.js` (search for `dashboard: { title:`).

| Hash | Partial idea | Who sees it |
|---|---|---|
| `#dashboard` | Dashboard | `dashboard.view` |
| `#my-profile` | Same employee-details partial, own record | People who cannot open the directory. Directory users open their record from the account menu. |
| `#employee-list` | Employee Directory | `users.view` |
| `#departments` | Departments | `departments.view` |
| `#designations` | Designations | `designations.view` |
| `#daily-attendance` | Daily register | `attendance.daily.view` |
| `#face-attendance-test` | Supervised face terminal | `attendance.face.enroll` or `attendance.settings.manage` |
| `#monthly-attendance` | Month payroll will read | `attendance.monthly.view` |
| `#manual-attendance` | Type or import a day | `attendance.manual.view` |
| `#attendance-workbench` | Corrections, leave, overtime decisions | `attendance.corrections.view` |
| `#attendance-settings` | Shifts, weekly off, policies, holidays | `organization_rules.view` |
| `#field-operations-my-work` | Assigned field work | Active field profile or assigned work |
| `#field-operations-my-claims` | Own claims | Same |
| `#field-operations-overview` | Manager overview | Manage, review, or view |
| `#field-operations-field-work` | Assignments | Same |
| `#field-operations-travel-claims` | Claim register | Same |
| `#field-operations-settings` | Field settings | `field_operations.manage` |
| `#device-logs` `#sync-runs` `#face-logs` `#activity-logs` | Logs | Hidden unless `HRMS_SHOW_LOGS_MONITORING` is true, and the person has the log key |
| `#payroll` | Payroll workspace | `payroll.view` or `payroll.process` |
| `#employee-careers` | Internal jobs and referrals | Any linked HRMS user |
| `#my-interviews` | Interviews this person sits on | Panel membership, not a generic role |
| `#recruitment-dashboard` | Hiring overview | Recruitment intents |
| `#recruitment-hiring-jobs` | Jobs from headcount | Recruitment intents |
| `#recruitment-candidate-pipeline` | Candidates | Recruitment intents |
| `#recruitment-onboarding` | Joiners | `onboarding.view` intent |
| `#recruitment-setup` | Forms, scorecards, mail | `setup.view` intent |
| `#exit-management-v2` | Exit desk | Exit keys. Label changes for task-only and queue-only users. |
| `#employee-relations-v2` | ER desk | HR relations keys |
| `#hr-cases-my-actions` | Employee statement or warning | Only when that person owes an action |
| `#requests` | Request Center | Request keys, or the attendance corrections view key |
| `#performance-overview` | Performance home | `performance.view` or a team key |
| `#performance-objectives` | KRAs and KPIs | Same |
| `#performance-team` | Team | Team key |
| `#performance-appraisals` | Appraisals | View or team |
| `#performance-workbench` | Reviewer workbench | Team / workbench keys |
| `#performance-settings` | Cycle and rules | `performance.settings.manage` |
| `#messages` | Messages | Messaging keys |
| `#settings` | Company and own preferences | Settings keys, plus own preferences for everyone |
| `#roles-permissions` | Matrix | Role-admin keys |

Hidden on purpose in the live menu:

- **WorkHive** and **Performance Rules** (scoring helpers). Appraisals run through **Performance**.
- Older **Appraisals** menu (Appraisal Dashboard, My Appraisal, Team Appraisals, Appraisal Setup, Review & Finalize). Routes still exist. Do not delete them casually, and do not put them back in the sidebar unless product asks.
- **Logs & Monitoring** unless `HRMS_SHOW_LOGS_MONITORING=true`.
- Standalone Employee Movements, Employee Configuration, and Headcount Plan. Those jobs now live on the employee record, Departments, Designations, and Recruitment. Old URLs redirect.

Shell chrome (everyone who can open HRMS): sidebar, employee search when allowed, device clock, light/dark theme stored in preferences, notification bell, account chip, and a collapsed menu on a phone. Interface languages wired in the account area: English, Hindi, Telugu, Tamil, Kannada, Malayalam. Attendance dates follow the company timezone. The self-attendance clock shows the device time. The punch is stored by HRMS.

---

## 8. Module map and flows

Each subsection is the path a record takes, then the code that owns it.

### 8.1 Dashboard

**Flow.** After login the shell opens `#dashboard`. The summary (headcount, present, absent, late, on leave, overtime) is loaded for the signed-in audience. An employee sees self-service. A manager with direct reports sees My Team. A department head sees Department Overview. HR and admin see the company. A released payslip can show on an employee dashboard. Payroll itself does not.

**Code.**

- Page: `API/V1/HRMS/HRMSDashboardApiController.php` (`dashboard`, `data`, `summary`)
- Model: `app/Models/HRMS/HRMSDashboardModel.php`
- View: `app/Views/Hrms/pages/dashboard.php`
- Routes: `/hrms/admin/page/dashboard`, `/hrms/admin/dashboard/data`, `/hrms/admin/summary`, plus `/api/v1/hrms/dashboard/*`

### 8.2 Employees, departments, designations

**Flow.**

```text
HR creates or imports a person
  → optional eFactor identity check and link
  → invitation / digital access
  → employee record holds job, manager, department, designation, branch
  → Employee Setup holds salary, statutory, bank, attendance profile
  → My Profile is the same record, scoped to the signed-in employee
```

Employment changes (transfer, manager, status) start from the employee record. The old standalone movements page stays hidden; only its JSON remains for callers that still need it.

Departments and designations are HRMS tables. Creating or editing them also mirrors into the common-master tables through `HRMSPortalModel` (`saveDepartmentCommon`, `saveDesignationCommon`). Brand scope is mandatory. An invalid brand is rejected.

Salary is not typed on the payroll screen. It is saved on the employee under Salary Structure (draft, then activate, with an effective date, monthly CTC, monthly gross, and a breakup that must equal gross). Payroll will not calculate a person who has no **active** structure with monthly gross greater than zero.

**Code.**

- `API/V1/HRMS/HRMSEmployeesApiController.php` — directory pages, CRUD, import, eFactor link, access repair
- `API/V1/HRMS/Employees/` — directory, movements, setup, organisation, positions
- `API/V1/HRMS/HRMSCompanySetupApiController.php` — branches page, ERP branch sync, grant HR staff
- `API/V1/HRMS/HRMSUserProfileApiController.php` — profile popup
- `API/V1/HRMS/HRMSEmployeeSelfServiceApiController.php` — own-record actions
- Models: `HRMSEmployeeModel.php` (large; directory, dashboard summary, profile), `HRMSEmployeeRecordModel.php`, `HRMSEmployeeDirectoryModel.php`, `HRMSEmployeeSetupModel.php`, `app/Models/HRMS/Employees/`
- Services: `app/Services/HRMS/Employees/` (assignment, digital access, department lifecycle, branch assignment)
- Views: `app/Views/Hrms/pages/employees/`, `employee-list.php`, `employee-details.php`, `departments.php`, `designations.php`

Important routes (all under `hrms/admin/` unless noted):

- `POST employees/store`
- `POST employees/verify-efactor`, `POST employees/(:num)/link-efactor`
- `POST employees/send-invitation`
- `GET employees/(:num)/digital-status`
- `POST employees/(:num)/access` and the access-check / access-repair routes
- `GET employees/import/template`
- `POST settings/branches/sync`, `POST company-setup/sync-erp-branches`, `POST company-setup/grant-hr-staff`

`hrms_users.id`, Factor user id, and `external_user_id` are three different keys. File storage uses the Factor user id (`files/users/{factor_user_id}/hrms/...`).

### 8.3 Attendance

Attendance is the largest subsystem. It has three writers and one register.

**Writers.**

1. **Device / external face app.** A terminal with its own credential calls `/api/v1/hrms/attendance/device/*` (no admin cookie). A separate Face app uses Bearer auth on `/api/v1/hrms/attendance/*`, checked by `AttendanceExternalAuthGuard`. Do not put a route-filter alias on those routes. Production `Filters.php` is shared and does not register one.
2. **Self attendance.** The employee checks in and out on My Profile. GPS and a live camera may be required. This does not need the Attendance menu permission. Eligibility for today comes from the policy (office, WFH, and so on).
3. **HR manual entry and the workbench.** HR types a missing day, or decides a correction, leave, or overtime request.

**Register.**

```text
Raw punches land in attendance_db
  → HRMS builds the day (present, late, absent, missed punch, leave, week off, half day, WFH, holiday)
  → Daily Attendance is one date
  → Monthly Attendance is the month Payroll reads
  → Pending means “no row yet”, not “absent”
```

Leave and overtime requests are **submitted** in Request Center and **decided** in the Attendance Workbench. Approving them in the generic request inbox is not the leave decision. Workbench approval updates paid leave or loss of pay and writes the daily row. Submitting a request does not deduct balance by itself.

A half-day leave request is not the attendance status Half Day. Half-day leave is allowed only when the policy says so, and only for one date. A request that touches a payroll-finalized month is refused.

**Settings (Attendance Settings, the V2 workspace).** Shifts, weekly off, holidays, attendance policies, leave policies, approval rules, and deduction/bonus rules. Employee Attendance Setup (update 3B) attaches a policy and shift inheritance to a person. Named shifts exist so a branch or person can override the company default.

**Face.** Enrollment, duplicate review, revoke, and template sync are admin routes under `hrms/admin/attendance/employees/(:num)/face`. Secrets are never returned on device GET. Rotate and revoke are separate posts. The Face Attendance Test page is a supervised local terminal (`HRMSFaceAttendanceTestController`), not the production device API.

Field Operations does **not** write the attendance day. A tracking session must not create or change attendance.

**Code.**

- `API/V1/HRMS/HRMSAttendanceApiController.php` — daily, monthly, manual, corrections
- `API/V1/HRMS/HRMSSelfAttendanceApiController.php`
- `API/V1/HRMS/AttendanceEmployeeApiController.php` — HRMS-side registry, photo, face, devices
- `API/V1/HRMS/AttendanceDeviceApiController.php` — device credential APIs
- `API/V1/HRMS/AttendanceExternalApiController.php` — Bearer Face app
- `API/V1/HRMS/HRMSOrganizationApiController.php` — rules, calendars, shifts, employee setup
- Models: `HRMSAttendanceModel.php`, `HRMSAttendanceWorkbenchModel.php`, `HRMSSelfAttendanceModel.php`, `HRMSOrganizationModel.php`
- Services: `app/Services/HRMS/Attendance/` (policy engine, session interpreter, face enrollment, device auth, external guard, financial rules, approval policy, standard policies)
- Views: `app/Views/Hrms/pages/attendance/`
- JS/CSS: `HRMS_Assets/js/hrms-self-attendance.js`, `HRMS_Assets/js/attendance-settings-v2/`, `HRMS_Assets/css/attendance/`
- Contracts already written: `docs/hrms/Attendance/`

Attendance V1 is retired. Build on V2 (settings workspace, workbench, self attendance). Debug routes in `HRMS_Routes.php` are commented out. Leave them that way.

Bulk employee sync routes must stay registered **before** `employees/(:num)` or the word `sync-all` is captured as an id.

### 8.4 Requests

**Flow.**

```text
Employee submits in Request Center (status pending)
  → assignee is the department manager, or HR if there is no manager
  → workplace concerns go to HR only, never to the person named in the complaint
  → reviewer may return for information, reject, or cancel
  → leave and overtime are finished in the Attendance Workbench
  → resignation is taken into Exit (there is no Approve button on that row)
  → grievance / complaint is taken into Employee Relations
```

The person cannot approve their own request. Withdraw is allowed while the row is pending, under intake review, or returned for information.

Types the product cares about: leave (Casual, Sick, Earned, Unpaid; full day or half), overtime (hourly, or full-day on a holiday or weekly off), work from home, attendance correction, exit / resignation, workplace concern, grievance, complaint, hiring, payroll query, document request, and a general “other”.

**Code.**

- Page and actions: `API/V1/HRMS/HRMSRequestsApiController.php`
- Model: `app/Models/HRMS/HRMSRequestModel.php`
- View: `app/Views/Hrms/pages/requests.php`
- CSS: `HRMS_Assets/css/requests-v2.css`
- Routes are registered **before** the generic page fallback: `data`, `lookups`, `store`, `approve`, `reject`, `cancel`, `convert-to-exit`, `return-for-information`, `convert-to-hr-case`, `open-employee-relations`

### 8.5 Recruitment and careers

Canonical recruitment is the live writer. Recruitment V2 write endpoints return HTTP 410. Historical V2 reads remain so old rows can be inspected. New jobs, applications, and referrals must use the canonical controllers.

**Hiring flow.**

```text
Workforce / headcount plan
  → job opened from approved capacity
  → sourcing links (public careers URL, referral link)
  → application (public form or referral)
  → candidate pipeline
  → interviews (assigned employees see My Interviews)
  → decision
  → pre-offer (LOI + document checklist)
  → offer (candidate accept / decline on a public token URL)
  → onboarding
  → Employee Master
```

**Public URLs** (no admin shell), all served by `RecruitmentPublicApiController`:

```text
GET  hrms/public/recruitment/careers/(:segment)
GET  hrms/public/recruitment/job/(:segment)
GET  hrms/public/recruitment/form/(:segment)
POST hrms/public/recruitment/form/(:segment)/submit
GET  hrms/public/recruitment/pre-offer/(:segment)
POST hrms/public/recruitment/pre-offer/document/(:num)/upload
GET  hrms/public/recruitment/offer/(:segment)
POST hrms/public/recruitment/offer/(:segment)/respond
GET  hrms/public/recruitment/acknowledgement/(:segment)
```

Older public paths (`hrms/public/talent/...`, `hrms/public/careers/job/...`) alias the same controller. `hrms/public/recruitment-v2/...` is retired.

**Internal careers** (`#employee-careers`) is self-service for every HRMS user: open jobs and a privacy-safe referral list. The employee does not type the candidate’s application. The candidate applies through the share link. Interview notes and pay are not shown there.

**My Interviews** is shown only when this employee is on a panel. Scorecards post to `hrms/employee/recruitment/my-interviews/scorecard`.

**Code.**

- `API/V1/HRMS/Recruitment/` — dashboard, hiring jobs, pipeline, selection and offers, pre-offer, onboarding, setup, communications, referrals, public, my interviews
- `API/V1/HRMS/RecruitmentV2/` — retired writer (`RecruitmentLegacyRetirementController`) plus read leftovers
- `app/Models/HRMS/Recruitment/` and `RecruitmentV2/`
- `app/Services/HRMS/Recruitment/` (`InterviewWorkflowService`, `RecruitmentCommunicationOutboxService`, `RecruitmentPermissionResolver`)
- Views: `app/Views/Hrms/pages/recruitment/`, `app/Views/Hrms/public/`
- Mail: `app/Config/HRMSRecruitmentEmail.php` (its own SMTP, not the global `Email.php`). Treat that file as a secret.

Headcount JSON is under `hrms/admin/headcount-plan/` and also `api/v1/hrms/recruitment/workforce-plan`.

### 8.6 Onboarding into the employee master

Onboarding is the last recruitment stage, not a separate product. An accepted offer produces a checklist (documents, tasks). Completing it creates or updates the employee. Legacy checklist models still exist (`HRMSOnboardingChecklistModel`, `HRMSOnboardingDocumentsModel`). The screen to use is `#recruitment-onboarding` and `RecruitmentOnboardingApiController`.

Detail hashes such as `#recruitment-onboarding-123` and `#recruitment-job-123` are parsed in `hrms.js` and loaded as workspace partials with an id query. They are not separate route files.

### 8.7 Payroll

**Flow.**

```text
Active salary on the employee
  + monthly attendance ready (no open evidence)
  → draft calculation (salary, attendance, leave, overtime, one-time adjustments)
  → confirm calculation
  → review and finalize (locks the month)
  → record that payment happened outside HRMS
  → generate and release payslips
```

Eligible people: active employees, plus people who left on or after the first of the month, minus people Exit has excluded. Excluded rows show under “Excluded by Exit Management” and are not in the payable total.

Missing bank warns and blocks **Confirm Payment**. It does not block calculation. Missing salary, attendance not ready, or open evidence blocks calculation. Finalize is refused if attendance changed after the draft, evidence is still open, or a line is failed, on hold, or skipped. A locked period is not recalculated from this workspace.

The live screen does not show a separate Approve button or a Send to Finance button. Older months can still carry statuses from the earlier engine (Pending Approval, Approved, Reopened, Failed).

**Finance.** Optional. `Config\HrmsFinance` defaults to `$enabled = false`. When a deployment turns it on, the mode is `erp_bridge`: HRMS writes a payroll payment request into `erp_db`, and Finance reads it. Do not insert into a finance database directly. Currency default is INR. The response event key is `finance.hrms.payroll_payment.completed`. The request key is `hrms.finance.payroll_payment.requested`.

**Clear run.** `HRMS_PayrollClearRun::ENABLED` is false. Leave it false unless you are explicitly doing that maintenance action.

**Code.**

- `API/V1/HRMS/HRMSPayrollApiController.php`
- `API/V1/HRMS/HRMSPayrollV2ApiController.php` (current workspace)
- Model: `app/Models/HRMS/HRMSPayrollModel.php`
- Services: `app/Services/HRMS/Payroll/`, `HrmsFinancePayrollBridgeService.php`, `HrmsFinanceHttpClient.php`
- Views: payroll partials under `app/Views/Hrms/pages/` (`payroll`, `process-payroll`, `process-payroll-v2`, `salary-structure`)

Company components and templates are a payroll settings surface (`payroll-company-settings`), not a tab inside the month. PF, ESI, professional tax, and TDS on that page are a policy summary, not a second calculator.

### 8.8 Exit

Exit V1 was retired on 11 December 2026. The only workspace is Exit Management V2.

**Flow.**

```text
Employee submits Exit / Resignation in Requests
  → reviewer (department manager, or HR if none) chooses Take into Exit Management
  → they cannot take their own request
  → HRMS creates the case and submits it (status Review)
  → the request becomes Converted to Exit Management
  → HR confirms last day, notice, manager, HR owner
  → Start offboarding (tasks from templates: HR, Manager, Employee, IT/Admin, Finance)
  → exit interview and documents
  → settlement (draft → ready → finalized)
  → while settlement is open, monthly payroll excludes the person
  → Complete only when required tasks are done, the last working day has passed, and settlement is finalized
  → Employee Master is updated
```

HR can also create a case directly: Resignation, Termination, Retirement, Contract End, or Other. Direct creates are submitted immediately.

Screen statuses: Draft, Review (submitted), Offboarding, On Hold, Withdrawal Pending, Withdrawn, Completed, Rejected, Cancelled.

Withdrawal is only for a resignation, and only from Offboarding or On Hold. An older exit engine still has a longer status chain on historical rows. If My Exit opens because of an old row, follow that screen. New work goes through V2.

The sidebar label changes with permission: full desk, My Exit (only when a case or acknowledgement is waiting), Exit Tasks (department clearance only), or Exit Cases (queue without the full desk).

**Code.**

- `API/V1/HRMS/ExitManagementV2/ExitManagementV2ApiController.php`
- `app/Models/HRMS/ExitManagementV2/`
- `app/Services/HRMS/ExitManagementV2/` and `app/Services/HRMS/ExitManagement/ExitPermissionResolver.php`
- View: `app/Views/Hrms/pages/exit-v2/index.php`
- JS/CSS: `HRMS_Assets/js/exit-v2.js`, `HRMS_Assets/css/exit-v2.css`

`writable/retired/exit_v1_20261211/` is the retired copy. Do not wire routes back to it.

### 8.9 Employee relations

The live desk is Employee Relations V2: Open, then Resolved, then Closed. The deeper HR Cases API is still the engine for statements, warnings, approvals, and referrals.

**How a case opens.**

1. New Case on the desk (title, category, priority, confidentiality, description, subject).
2. Take into Employee Relations on a workplace, grievance, or complaint request.
3. From resignation intake, HR may open a relations case beside the exit. Relations does not itself start an exit.

Categories: Workplace Concern, Grievance, Conduct, Harassment, Policy, Other.

A normal employee does not see the menu because they are mentioned. It appears when they owe a statement, or they must acknowledge an issued written or final warning. They then see **My ER Actions**, not the full desk.

Referrals exist from a case to a PIP and to Exit (`refer/pip`, `refer/exit`). Exit stays the owner of leaving. Relations stays the owner of the concern.

**Code.**

- `API/V1/HRMS/EmployeeRelationsV2/EmployeeRelationsV2ApiController.php`
- `API/V1/HRMS/HrCases/HrCasesApiController.php` (warnings, approvals, contact attempts, audit, insights)
- Models under `app/Models/HRMS/EmployeeRelationsV2/` and `app/Models/HRMS/HrCases/`
- Services under `app/Services/HRMS/EmployeeRelationsV2/` and `app/Services/HRMS/HrCases/`
- View: `app/Views/Hrms/pages/employee-relations-v2/index.php`

### 8.10 Performance

Performance is the live appraisal product. Legacy Appraisals controllers and routes remain installed and must stay routable. The sidebar does not show them.

**Flow.**

```text
HR opens a period and assigns KRAs / KPIs
  → employee updates progress
  → manager verifies
  → appraisal: employee review → manager review → manager completion
  → HR workbench (calibration, recommendations)
  → outcome
```

Screens: Overview, KRAs & KPIs, Team Performance, Appraisals, Workbench, Settings (appraisal setup, KRA/KPI rules, recommendation rules, general).

Employees have `performance.view`. Managers add team, objective, review, and recommendation keys. HR and Admin add periods, outcomes, and `performance.settings.manage`. Payroll and Viewer do not get this menu in the standard matrix.

**Code.**

- Pages: `app/Controllers/HRMS/Performance/PerformanceController.php`
- JSON: `API/V1/HRMS/Performance/PerformanceApiController.php`
- Model: `app/Models/HRMS/Performance/PerformanceModel.php`
- Service: `app/Services/HRMS/Performance/PerformanceService.php`
- Views: `app/Views/Hrms/pages/performance/`
- JS/CSS: `HRMS_Assets/js/performance/`, `HRMS_Assets/css/performance/`

Legacy, still routed, not in the menu:

- `API/V1/HRMS/Appraisals/` and `API/V1/HRMS/HRMSAppraisalsApiController.php`
- `API/V1/HRMS/HRMSWorkHiveApiController.php` and `HRMSWorkHiveModel.php`
- `API/V1/HRMS/HRMSPerformanceRulesApiController.php`

Do not add a DMS dependency to appraisals. Do not show calibration notes to the employee.

### 8.11 Field operations

Assigns visits and reviews expense claims. It does not mark attendance.

```text
Manager creates an assignment (draft, then issued)
  → field employee starts, evidences, and completes only work assigned to them
  → employee submits an expense claim with proof
  → manager reviews the claim
```

Menu split when someone is both an agent and a manager: My Work, Management, Administration. Settings need `field_operations.manage`.

Tracking is a bridge into the Tracking module (`HrmsTrackingGrantService`, `HRMSTrackingGrantApiController`). A tracking session must not write the attendance day.

**Code.**

- `API/V1/HRMS/HRMSFieldOperationsApiController.php`
- Models: `HRMSFieldOperationsModel.php`, `HRMSFieldExpenseClaimModel.php`, `HRMSFieldTravelBudgetModel.php`
- Proof check: `app/Services/HRMS/FieldExpenseProofValidator.php`
- Views: `app/Views/Hrms/pages/field-operations*.php`
- JS/CSS: `HRMS_Assets/js/field-operations-*.js`, `HRMS_Assets/css/field-operations-*.css`

### 8.12 Messages

Durable history is REST into `hrms_db`. Live delivery is a WebSocket (protocol v1) when `HRMS_MessagingRealtime` is on. Polling remains the safety path and dedupes by message id.

Defaults in code: realtime master switch on, WebSocket URL `wss://efactor.tech:33060`, overridable with `MESSAGING_REALTIME_ENABLED`, `MESSAGING_WEBSOCKET_URL`, `MESSAGING_REALTIME_DEBUG`. If the socket is down, saved messages still load over REST.

Shared messaging routes are `app/Config/Messaging/Routes.php`, required at the bottom of `HRMS_Routes.php`. There is also a `messaging_db` connection for the central messaging product. Do not collapse the two stores without a migration plan.

**Code.** `API/V1/HRMS/HRMSMessagesApiController.php`, `HRMSMessageModel.php`, `API/V1/HRMS/HRMSAnnouncementsApiController.php`, `HRMSAnnouncementModel.php`.

### 8.13 Settings, company documents, roles

**Settings** (`#settings`): company profile, logo, preferences, and the company documents and policies tab.

- `API/V1/HRMS/HRMSSettingsApiController.php`
- `API/V1/HRMS/HRMSCompanyDocumentsApiController.php`
- `app/Models/HRMS/HRMSSettingsModel.php`
- `app/Services/HRMS/CompanyDocuments/`
- Employees read and acknowledge policies from My Profile, not from the admin settings tab.

**Roles** (`#roles-permissions`): `HRMSRolesApiController` and `HRMSRolesModel`. Audit rows go to `hrms_audit_logs`.

**Companies / GRID.** `HRMSController::companies`, plus `grid-sync/continue`, `status`, `retry`, and `manual`. GRID sync is a bounded batch after Factor and HRMS access checks. The response does not contain identity rows. It needs `users.identity.view` or `factor_assets.manage`, and a CSRF check.

### 8.14 Logs

Device logs, sync runs, face logs, and admin activity logs exist in `HRMSLogsMonitoringApiController` and `HRMSLogsMonitoringModel`. The menu stays off unless the environment variable `HRMS_SHOW_LOGS_MONITORING` is true. Default in the shell is false.

### 8.15 Work presence

`HRMSWorkPresenceApiController` and `HRMSWorkPresenceModel` support presence beside attendance. Do not confuse a presence ping with a punch. Punches are the attendance ledger.

---

## 9. End-to-end life of a person

This is the path across modules. Each box is a different owner. Do not shortcut by writing the later table from the earlier screen.

```text
Public careers or referral
        │
        ▼
Candidate pipeline → interviews → offer → pre-offer documents
        │
        ▼
Onboarding checklist
        │
        ▼
Employee Master  +  Factor identity link  +  access invitation
        │
        ├── Department, designation, manager, branch
        ├── Attendance profile, shift, face enrollment
        └── Salary structure (must be active before payroll)
        │
        ▼
Working life
        ├── Self attendance or device punch → daily row → monthly register
        ├── Requests → workbench (leave, OT, correction)
        ├── Performance periods, KPIs, appraisal
        ├── Field assignments and claims (if a field profile exists)
        ├── Messages and company-document acknowledgements
        └── Monthly payroll (after attendance is ready) → payslip
        │
        ▼
Leaving
        Request: Exit / Resignation
        → Exit V2 case → offboarding tasks → settlement
        → excluded from payroll while settlement is open
        → Employee Master updated on complete

Beside that, at any time:
        Workplace concern request → Employee Relations case
        (may later refer to Exit; it does not replace Exit)
```

---

## 10. Routing rules

File: `app/Config/HRMS_Routes.php` (about 1,700 lines). Loaded from `app/Config/Routes.php`.

Patterns you will see, all still valid:

| Style | Example | Use |
|---|---|---|
| Shell | `GET hrms/admin` | `HRMSController::index` |
| Page partial | `GET hrms/admin/page/employee-list` | Returns HTML |
| Admin JSON | `GET/POST hrms/admin/employees/...` | What the current screens call |
| Clean alias | `GET/POST api/v1/hrms/...` | Same controllers, ERP-style prefix |
| Public | `hrms/public/recruitment/...` | No admin session |
| Employee self-service | `hrms/employee/recruitment/my-interviews` | Panel member, not HR |
| Device | `api/v1/hrms/attendance/device/*` | Device credential, no cookie |
| External face | `api/v1/hrms/attendance/*` | Bearer guard |

Rules:

1. Register a specific route before a `(:segment)` or `(:num)` route that could swallow it.
2. Register page routes before `hrms/admin/page/(:segment)`.
3. Keep old `hrms/admin/...` URLs working when you add an `api/v1/hrms/...` alias. The UI has not fully moved.
4. Recruitment V2 **writes** must keep returning 410 through `RecruitmentLegacyRetirementController`.
5. Do not attach a CI route filter to the external attendance APIs.
6. Disabled debug routes stay commented. They returned 500s on live when the methods were removed.

JSON from the browser should send `credentials: 'same-origin'`, `Accept: application/json`, and `X-Requested-With: XMLHttpRequest`. Mutations that the shell protects also need the CSRF token the page already uses (GRID sync is one of these).

---

## 11. API controller index

All paths below are under `API/V1/HRMS/`.

| File | Owns |
|---|---|
| `HRMSDashboardApiController.php` | Dashboard HTML and summary JSON |
| `HRMSEmployeesApiController.php` | Directory, employee CRUD, import, eFactor, access |
| `HRMSEmployeeSelfServiceApiController.php` | Own profile actions |
| `HRMSUserProfileApiController.php` | Profile popup |
| `HRMSCompanySetupApiController.php` | Branches, ERP branch sync, HR staff grant |
| `Employees/*` | Directory, movements, setup, organisation, positions |
| `HRMSAttendanceApiController.php` | Daily, monthly, manual, corrections |
| `HRMSSelfAttendanceApiController.php` | Check in / check out |
| `AttendanceEmployeeApiController.php` | Registry, photo, face, device provision |
| `AttendanceDeviceApiController.php` | Device client |
| `AttendanceExternalApiController.php` | External Face app |
| `HRMSFaceAttendanceTestController.php` | Supervised test terminal |
| `HRMSOrganizationApiController.php` | Rules, shifts, calendars, employee attendance setup |
| `HRMSRequestsApiController.php` | Request Center |
| `HRMSPayrollApiController.php` / `HRMSPayrollV2ApiController.php` | Payroll |
| `Recruitment/*` | Canonical hiring through onboarding and public pages |
| `RecruitmentV2/*` | Retired writes, leftover reads |
| `ExitManagementV2/*` | Exit desk |
| `EmployeeRelationsV2/*` | Relations desk |
| `HrCases/*` | Case engine, warnings, referrals |
| `Performance/*` | Live performance JSON |
| `Appraisals/*` | Legacy appraisals |
| `HRMSWorkHiveApiController.php` | Legacy WorkHive |
| `HRMSPerformanceRulesApiController.php` | Legacy scoring rules |
| `HRMSFieldOperationsApiController.php` | Field work and claims |
| `HRMSTrackingGrantApiController.php` | Tracking access bridge |
| `HRMSMessagesApiController.php` | Messages |
| `HRMSAnnouncementsApiController.php` | Announcements |
| `HRMSSettingsApiController.php` | Settings |
| `HRMSCompanyDocumentsApiController.php` | Policies |
| `HRMSRolesApiController.php` | Matrix |
| `HRMSLogsMonitoringApiController.php` | Logs |
| `HRMSWorkPresenceApiController.php` | Presence |
| `HRMSPublicTalentApiController.php` / `HRMSTalentApiController.php` | Older talent entry points; public traffic should go through `RecruitmentPublicApiController` |
| `HRMSRecruitmentApiController.php` | Older recruitment controller; new work goes to `Recruitment/*` |

---

## 12. Services worth knowing before you edit

| Area | Path | Why it exists |
|---|---|---|
| Access decision copy | `app/Services/HRMS/Authorization/HrmsAccessDecision.php` | Titles and reason codes for 401/403 |
| Factor schema name | `app/Services/HRMS/Authorization/FactorSchema.php` | Qualifies `brands` and `branches` |
| Factor identity | `ErpFactorIdentityVerifier.php`, `FactorAuthorizationService.php`, `FactorApiV1Client.php` | Proves the login and the brand |
| Brand id | `CanonicalBrandId.php`, `FactorOrganizationKey.php` | One canonical id |
| Attendance policy | `Attendance/AttendancePolicyEngine.php`, `AttendanceStandardPolicies.php` | How a day becomes present, late, leave, LOP |
| Attendance money | `Attendance/AttendanceFinancialRuleService.php` | Deduction and bonus rules feeding payroll |
| Selfie rules | `Attendance/SelfAttendanceEvidencePolicy.php` | When GPS or a photo is required |
| Face | `Attendance/AttendanceFaceEnrollment.php`, `AttendanceFacePunchService.php`, `AttendanceExternalAuthGuard.php` | Templates, punches, Bearer auth |
| Devices | `Attendance/AttendanceDeviceAuthService.php` | Device credentials |
| Employee access | `Employees/EmployeeDigitalAccessService.php` | Invitation and repair |
| Branch sync | `Administration/ErpCompanyBranchSyncService.php` | Factor branches into the HRMS branch list |
| HR grant | `Administration/ErpHrStaffGrantService.php` | Grant HR staff from company setup |
| Payroll bridge | `HrmsFinancePayrollBridgeService.php` | Writes the ERP request, not finance_db |
| Recruitment mail | `Recruitment/RecruitmentCommunicationOutboxService.php` | Outbox, then SMTP from `HRMSRecruitmentEmail` |
| Interviews | `Recruitment/InterviewWorkflowService.php` | Panel and scorecards |
| Exit permissions | `ExitManagement/ExitPermissionResolver.php` | Which exit desk variant |
| ER intake | `EmployeeRelationsV2/EmployeeRelationsRequestIntakeService.php` | Request → case |
| Case referral | `HrCases/HrCaseReferralService.php` | PIP and exit referrals |
| Performance | `Performance/PerformanceService.php` | Periods, objectives, reviews |
| Files | `HRMSStorageService.php` | Root resolution |
| Tracking grant | `HrmsTrackingGrantService.php` | Field tracking access |
| Statutory | `HRMSStatutoryProfileService.php` | PF, ESI, PT, TDS flags on the employee |

---

## 13. Files and storage

`Config\HRMS_Storage::root()` resolves in this order:

1. Environment variable `HRMS_STORAGE_ROOT`
2. On Linux, `/var/www/html/files` when that directory already exists
3. `{DOCUMENT_ROOT}/files` or `{FCPATH}/files`

Employee documents:

```text
{root}/users/{factor_user_id}/hrms/...
```

Examples already on this machine:

- attendance evidence under `files/users/{id}/hrms/attendance/evidence/{year}/{month}/`
- performance KPI evidence under `files/users/{id}/hrms/performance/kpis/{id}/evidence/`
- recruitment resumes under `files/hrms/recruitment/{brand}/...`
- face enrollment images under `files/attendance/Face_Recognition/{brand}/...`
- brand logos under `files/ControlCenter/brands/logos/`

A missing root fails closed. The config does not create it. On Windows, a leftover `C:\var\www\html\files` must not steal uploads from the AMPPS `files` folder. That bug is already guarded in `HRMS_Storage`. Do not remove the guard.

Uploaded recruitment files may be stored with a `.php` suffix plus a directory `.htaccess` so they are not executed. Keep that pattern when you add an upload.

Never return an absolute filesystem path, a token, or a stack trace to the browser.

---

## 14. Configuration and environment

| Key or constant | Where | Effect |
|---|---|---|
| `HRMS_DB_HOST`, `HRMS_DB_PORT`, `HRMS_DB_DATABASE`, `HRMS_DB_USERNAME`, `HRMS_DB_PASSWORD`, `HRMS_DB_CHARSET`, `HRMS_DB_COLLATION`, `HRMS_DB_TIMEZONE` | `HRMS_Database.php` | `hrms_db` |
| `ERP_DB_*` | `ERP_Database.php` | `erp_db` |
| CI default group | `Database.php` | Factor schema name (`factor_db2` locally) |
| `HRMS_STORAGE_ROOT` | `HRMS_Storage.php` | Upload root |
| `HRMS_SHOW_LOGS_MONITORING` | shell in `index.php` | Logs menu. Default false. |
| `MESSAGING_REALTIME_ENABLED`, `MESSAGING_WEBSOCKET_URL`, `MESSAGING_REALTIME_DEBUG` | `HRMS_MessagingRealtime.php` | Live chat |
| `HRMS_DIAGNOSTICS` | `HRMS_Diagnostics.php` | Browser diagnostic block. Default off. Server log still gets the real error. |
| `HRMS_AUTHORIZATION_DIAGNOSTICS`, `HRMS_AUTHORIZATION_DIAGNOSTIC_ADMINS` | same file | Entry-page auth matrix for listed Factor user ids only |
| `HrmsFinance::$enabled` | `HrmsFinance.php` | Finance handoff. Default false. |
| `HRMS_PayrollClearRun::ENABLED` | `HRMS_PayrollClearRun.php` | Clear-run button. Default false. |
| `HRMSRecruitmentEmail` | that config class | Recruitment SMTP only |

Do not paste SMTP passwords, device secrets, Bearer tokens, or database passwords into tickets, markdown, or chat. Point at the config file.

`HRMS_Diagnostics` is built so it can be removed later: the browser block, the `hrmsDiag*` helpers in `HRMSBaseController`, and the matching block in `hrms.js`. Call sites are null-guarded.

---

## 15. Frontend conventions

Before changing a screen, read `.cursor/rules/erp-ui-design-brain.mdc`.

Practical rules that match this codebase:

- One shell (`index.php`) plus a partial. Do not build a second full HTML document for an admin page.
- Add the hash to the route table in `hrms.js` and a matching `hrms/admin/page/...` route.
- Keep `data-route` on sidebar links in sync with the hash.
- Use `fetch` with same-origin credentials. Check `success` on the JSON. Restore the button if the call fails.
- Escape every dynamic string in PHP (`htmlspecialchars` / the local `hrms_e()` helper).
- Use `--ems-*` tokens. Do not hardcode theme colors.
- Lucide icons must be refreshed after you inject HTML (`refreshIcons` in the shell).
- Permissions in the view hide controls. Duplicate the check in the controller.
- Loading, empty, and error states are required on every async region.
- PHP 7.4 in any new PHP. ES5-friendly JavaScript where the surrounding file is written that way. `hrms.js` uses `const`/`let` already; match the file you are editing.
- Do not add jQuery to a page that does not already use it.

Assets are served from `HRMS_Assets/` and cache-busted in the shell with a version query. There is no webpack step. Edit the file the browser loads.

Public careers CSS/JS: `HRMS_Assets/css/careers-public.css`, `HRMS_Assets/js/careers-public.js`, views under `app/Views/Hrms/public/`.

---

## 16. What is retired, and what is only hidden

| Item | State | What to do |
|---|---|---|
| Exit V1 | Retired 2026-12-11. Copy in `writable/retired/exit_v1_20261211/`. | Use Exit V2 only. |
| Attendance V1 | Retired. Notes in `writable/reports/ATTENDANCE_V1_RETIRED_20261209.md`. | Use the V2 workbench and settings. |
| Recruitment V2 writes | HTTP 410. | Use `API/V1/HRMS/Recruitment/`. |
| Recruitment V2 reads | Still on, for old rows. | Do not create data through them. |
| Appraisals menu, WorkHive, Performance Rules | Hidden. Routes and controllers remain. | Change Performance unless you are fixing a legacy row. |
| Logs menu | Off unless the env flag is set. | Do not force it on in the view. |
| Employee movements / headcount standalone pages | Redirected. | Edit the employee record or Recruitment. |
| `HRMS_AttendanceDatabase` | Deprecated proxy. | Call `Attendance_Database`. |
| `writable/package_stage/*` | Zip snapshots of older dates. | Never patch these and expect the site to change. |

---

## 17. Integrations

| System | Direction | Contract |
|---|---|---|
| Factor / eFactor | Login, brands, branches, module access, user id | CI default database plus `app/Services/HRMS/Authorization/` |
| eFactor identity on the employee | Link and verify | `employees/verify-efactor`, `employees/(:num)/link-efactor` |
| GRID | Company sync batches | `HRMSController` grid-sync routes |
| Attendance devices and Face app | Punches and templates into `attendance_db` | Device routes and `AttendanceExternalAuthGuard` |
| Finance | Optional payroll payment request | `HrmsFinance`, ERP bridge only |
| Tracking | Field-staff tracking access | `HrmsTrackingGrantService` |
| DMS | Offer-letter copy | `HrmsOfferLetterDmsSync`. Appraisals must not grow a DMS dependency. |
| Mail | Candidate messages | `HRMSRecruitmentEmail` plus the recruitment outbox |
| WebSocket | Live chat | `HRMS_MessagingRealtime`. REST still persists the message. |

`ErpRequestsHttpClient` and `FactorAssetHttpClient` are HTTP clients for those bridges. Prefer the service that already wraps them.

---

## 18. SQL and existing docs

Hand-applied SQL (read the header before running; many are optional or one-time):

```text
docs/sql/optional/HRMS_Attendance_V2_Defaults_And_Rules.sql
docs/sql/optional/HRMS_Attendance_V2_Update_3B.sql
docs/sql/optional/HRMS_Self_Attendance_Mode_Office_Enum_20261208.sql
docs/sql/optional/HRMS_HR_Default_Attendance_And_Access_Grants.sql
docs/sql/hrms_collation/HRMS_Convert_utf8mb4_unicode_ci.sql
docs/sql/hrms_roles_20261123/
docs/sql/hrms_integrity_20261124/
```

There is no standing migration runner for HRMS. A schema change is a SQL file in `docs/sql/` plus the model change, applied deliberately on each database (`hrms_db` and `attendance_db` are not the same database).

User guide (screen behaviour, 8 December 2026, still the best business description):

```text
docs/hrms/user-guide/00-README.md
docs/hrms/user-guide/01-getting-started-and-roles.md
… through 17-roles-and-permissions.md
```

Attendance API write-ups: `docs/hrms/Attendance/`.

Historical engineering reports (deployment notes, not the current design): the other `docs/hrms/*.md` files. Useful when a comment cites a date. Do not treat a September 2026 report as newer than the code.

Offline checks, when you touch the areas they cover:

```text
php tests/hrms/hrms_portal_model_test.php
php tests/hrms/hrms_owned_dependencies_test.php
php tests/hrms/check_hrms_php74_compat.php
```

Run the test that matches your change. Do not assume a green historical report means the file you just edited is fine.

---

## 19. Local run

1. AMPPS Apache and MySQL running. This project is the web root `C:\Program Files\Ampps\www`.
2. Databases present: `factor_db2` (CI default), `hrms_db`, `attendance_db`, `erp_db`. Messaging uses `messaging_db` when chat’s central store is involved.
3. Credentials match `app/Config/Database.php`, `HRMS_Database.php`, `ERP_Database.php`, and `Attendance_Database.php`. Override HRMS and ERP with the environment variables in section 14 rather than editing production copies of those files.
4. Sign in through Factor, then open `/hrms/admin`. The Factor user must have an `hrms_users` row (`factor_user_id` or `external_user_id`) and ERP module access. A bare CI session cookie is not enough.
5. Uploads need the `files/` directory writable by Apache.
6. PHP runtime on the server that hosts production is 7.4.33. A newer local CLI does not make PHP 8 syntax safe to commit.

`writable/logs/` is where a 500 lands. `HRMS_Diagnostics` can add an `error_id` to the JSON when explicitly enabled. The browser must not receive the SQL or the stack trace.

---

## 20. How to change something safely

1. Find the hash in `hrms.js` and the route in `HRMS_Routes.php`.
2. Find the controller method. Prefer `API/V1/HRMS/...` over `HRMSController` unless the shell itself is the change.
3. Find the service if the rule is non-trivial (attendance day, payroll lock, exit complete, permission).
4. Find the model and the database (`hrms_db` vs `attendance_db` vs Factor).
5. Check the permission key in `index.php` and again in the controller. Add both, or neither.
6. If you add a page route, put it above `hrms/admin/page/(:segment)`.
7. If you add a JSON alias, keep the old `hrms/admin/...` URL.
8. Escape output. Scope every query by brand.
9. PHP 7.4 syntax. `php -l` the files you touched.
10. Do not “clean up” retired routes, the Factor schema qualifier, the mysqli slot in `HRMS_Database`, the attendance external auth guard, or the recruitment 410 responses as drive-by work.
11. Do not edit `writable/package_stage`.
12. UI changes: follow `.cursor/rules/erp-ui-design-brain.mdc`, then exercise the screen in a browser (the action, not only a screenshot), including the other page that reads the same record.

A visual-only change must not rename request fields, response keys, DOM `data-*` hooks, or permission checks.

---

## 21. Invariants

These are the mistakes that corrupt production data or lock people out.

- `hrms_users.id`, Factor user id, and `external_user_id` are not interchangeable.
- `erp_brand_id` is access. `brand_id` is the HR data scope. Queries use the data scope. Login uses both.
- Brands and branches are Factor tables. Departments and designations are `hrms_*` tables plus a common-master mirror.
- Punches and face templates live in `attendance_db`. The calculated register the UI shows is HRMS applying policy to those punches.
- Leave is requested in Requests and decided in the Attendance Workbench.
- Payroll reads finalized monthly attendance and an active salary. It does not own salary setup. Exit settlement removes the person from the payable month.
- Exit V2 is the only exit writer. Recruitment canonical controllers are the only recruitment writers.
- Field tracking does not write attendance.
- Device and external attendance APIs do not use the admin cookie. Do not “fix” them by requiring `Security_Controller` login.
- Deny overrides Allow for that user. The sidebar is not the authorization check.
- Collation is `utf8mb4_unicode_ci`. Timezone is `+05:30`.
- Frontend hides buttons. The controller rejects the action.
- Secrets (SMTP, device credentials, face templates, bank, salary) stay on the server.

---

## 22. Glossary

| Word | Meaning |
|---|---|
| Factor / eFactor | The identity and company system. HRMS is a module inside it. |
| Brand | One company. HR data is partitioned by brand. |
| Branch | An office of that company, owned by Factor, synced for HR screens. |
| Shell | `app/Views/Hrms/index.php` plus `hrms.js`. |
| Partial | The HTML fragment loaded into `#appContent`. |
| Hash route | `#employee-list` and the other menu keys. |
| Workbench | The decision screen: attendance corrections, or performance reviews. |
| Canonical recruitment | `API/V1/HRMS/Recruitment/`. The writer. |
| V2 | The current exit, relations, payroll workspace, and attendance settings. Not a license to ignore V1 data still in the database. |
| GRID | The company sync batch on `HRMSController`. |
| Portal model | `HRMSPortalModel`, HRMS-owned reads of ERP identity tables. |
| LOP | Loss of pay. Written when unpaid leave or absence is approved. |
| KRA / KPI | Performance objectives and the measures under them. |
| Pre-offer | LOI and document checklist before the employment offer response. |
| Settlement | Exit pay, calculated in Exit, not in the normal payroll month. |

---

## 23. First week for a new developer

1. Read this file once, then `docs/hrms/user-guide/01-getting-started-and-roles.md`.
2. Sign in and open `/hrms/admin`. Click Dashboard, My Profile or Employee Directory, Requests, and one module you will own.
3. In the browser network panel, watch the partial request (`/hrms/admin/page/...`) and the JSON that follows. That is the real API.
4. Open the matching controller under `API/V1/HRMS/` and the model it constructs.
5. Skim `HRMS_Routes.php` section comments (they are the module index) before adding a route.
6. For attendance work, read `docs/hrms/Attendance/HRMS_Attendance_Integration_API.md` and the V2 defaults report before changing a punch or a policy.
7. For a UI change, read `.cursor/rules/erp-ui-design-brain.mdc` and the existing partial before writing CSS.

When you are unsure which database a table is in, search the model for `HRMS_Database`, `Attendance_Database`, or `ERP_Database`. That call is the answer.
