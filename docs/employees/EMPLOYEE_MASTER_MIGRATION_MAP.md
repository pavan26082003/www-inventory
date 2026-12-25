# Employee Master Migration Map

Pre-migration contracts captured 2026-07-24. After migration: legacy controller methods become thin delegates to a **single** service/model path.

## Delegated (single implementation path) — Stabilization parity 2026-07-24

| Legacy route | Method | Permission | Brand/scope | Input (key) | Success | Error | Delegate target | Parity |
|--------------|--------|------------|-------------|-------------|---------|-------|-----------------|--------|
| `POST hrms/admin/employees/store` | POST | `users.create` | session brand | eFactor + org + joining | 200 `{employee_id, erp_user_id?}` | 422/500 | `EmployeeProfileService::createEmployee` | **PASS** (code + idempotency harness) / **NOT TESTED** (live session) |
| `POST hrms/admin/employees/verify-efactor` | POST | `users.view` | session brand | factor id/email/mobile | 200 verify payload | 404/409/422/500 | `EmployeeProfileService::verifyEfactorUser` | **PASS** (code) / **NOT TESTED** (live session) |
| `POST hrms/admin/employees/update[/(:num)]` | POST | `users.update` | session brand + id | employee fields + optional factor | 200 `{employee_id, erp_user_id?}` | 422/500 | validate + prepareEfactor then `EmployeeProfileService::updateEmployee` | **PASS** (code) / **NOT TESTED** (live session) |
| `POST hrms/admin/employees/lifecycle[/(:num)]` | POST | `users.update` | session brand + id | lifecycle/org fields | 200 `{employee_id, erp_user_id?}` | 422/500 | `EmployeeProfileService::updateLifecycle` | **PASS** (code + movement harness on employee 4) / **NOT TESTED** (live session) |

Additive `erp_user_id` on success payloads is intentional and non-breaking.

## New workspace endpoints

| Route | Method | Permission intent | Brand | Response |
|-------|--------|-------------------|-------|----------|
| `GET hrms/admin/page/employee-organization` | GET | organization.view | session | HTML aggregate |
| `GET hrms/admin/employees/organization-data` | GET | organization.view | session | JSON counts/links |
| `GET hrms/admin/page/employee-positions-workforce` | GET | workforce.view | session | HTML + legacy source label |
| `GET hrms/admin/employees/positions-workforce-data` | GET | workforce.view | session | JSON via WorkforceService |
| `GET hrms/admin/page/employee-movements` | GET | movements.manage / directory.view | session | HTML form |
| `POST hrms/admin/employees/movements/apply` | POST | movements.manage | session + assert employee brand | JSON movement result; `appraisal_action_requests_touched=false`; **manager_change → unsupported (no fake success)** | **PASS** (harness) |
| `GET hrms/admin/page/employee-setup` | GET | organization.view | session | HTML setup hub |
| `GET hrms/admin/employees/setup-data` | GET | organization.view | session | JSON |

## Not migrated (remain legacy / other domains)

| Route / area | Owner | Reason |
|--------------|-------|--------|
| `hrms/admin/page/employee-list\|details\|departments\|designations\|branches` | `HRMSEmployeesApiController` | Page render + payload still legacy; list/details operational |
| Dept/desig store/update/delete | Legacy employees controller | Setup owns IA; mutations not permanently moved to OrganizationApiController |
| `headcount-plan/data\|save\|status` | Recruitment `HiringJobsApiController` | Recruitment independent; Employee Workforce reads via WorkforceService only |
| Factor assets documents/bank | Legacy employees controller | Factor verify path; not Directory read |
| Talent onboarding convert / Exit | Talent domain | Movements must not absorb |
| Appraisal action requests | Appraisals | Not auto-processed by MovementService |

## Legacy duplicate field readers/writers (inventory)

| Field family | Writers | Readers | Policy |
|--------------|---------|---------|--------|
| name/email/phone/photo on `hrms_users` | create/update after Factor→ERP sync (`prepareEfactorEmployeePayload` / `createEmployee` / `updateEmployee`) | Directory list/details, payroll/attendance displays | One-way mirror only; ERP canonical for new identity reads |
| `external_user_id` | create/sync | Login bridge, Roles ERP mirror, IdentityResolver | Keep |
| `factor_user_id` | create/sync | Attendance punch, payroll bank, factor-assets | Keep; not Directory list hydration |

## Future employment-period model (not implemented)

HR Employee → Employment Period 1 → Employment Period 2 (rehire). One ERP identity. No destructive rehire this pass.
