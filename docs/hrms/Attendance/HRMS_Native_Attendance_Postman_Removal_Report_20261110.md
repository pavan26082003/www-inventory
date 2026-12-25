# HRMS Native Attendance — External Integration Removal Report

Date: 2026-11-10  
Scope: Remove inbound `/api/v1/hrms/attendance/integration/*` only; keep native session APIs.

## Deleted / changed files

### Deleted (inbound-only)
- `API/V1/HRMS/AttendanceIntegrationApiController.php`
- `app/Services/HRMS/Attendance/AttendanceIntegrationAuth.php`
- `app/Services/HRMS/Attendance/AttendanceIntegrationEmployeeCatalog.php`
- `app/Services/HRMS/Attendance/AttendanceIntegrationFactorGate.php`
- `app/Config/HRMS_AttendanceIntegration.local.php`
- `app/Config/HRMS_AttendanceIntegration.local.php.example`
- `tests/postman/HRMS_Attendance_Integration.postman_collection.json`
- `tests/postman/HRMS_Attendance_Integration.postman_environment.json`
- `tests/hrms/attendance_integration_api_verify.php`

### Changed
- `app/Config/HRMS_Routes.php` — removed all `api/v1/hrms/attendance/integration/*` routes
- `app/Config/HRMS_AttendanceIntegration.php` — restored **outbound-only** `serviceToken()` loader from `HRMS_AttendanceService.local.php` (keeps HRMS → Attendance filter sync)

### Preserved (shared / native)
- `AttendanceEmployeeApiController` + admin attendance employee/face routes
- `AttendanceEmployeeRegistry`, `AttendanceFaceEnrollment`, `AttendanceFacePunchService`, `AttendanceFaceTestService`
- `AttendanceApiClient` / `AttendanceApiRuntime` outbound sync
- `HRMS_AttendanceService.local.php` (outbound token; not deleted)
- `Database.php`, Attendance DB config, biometric encryption key, employee/attendance data

## Verification

| Check | Result |
|---|---|
| Integration employees URL | HTTP **404** |
| Outbound `serviceToken()` still resolvable | yes (length present; value not logged) |
| Native routes without session | HTTP **302** (login redirect) — Security_Controller preserved |
| SQL required | **None** |

## Native APIs for Postman (session `ci_session`)

| Need | Method | URL |
|---|---|---|
| Employees list | GET | `/hrms/admin/employees-data` |
| Employee details | GET | `/hrms/admin/page/employee-details?employee_id={id}` (HTML) |
| Registration status | GET | `/hrms/admin/attendance/employees/{id}/status` |
| Register/sync | POST | `/hrms/admin/attendance/employees/{id}/register` (no body) |
| Face status | GET | `/hrms/admin/attendance/employees/{id}/face` |
| Face enroll/replace | POST | `/hrms/admin/attendance/employees/{id}/face` |
| Face revoke | DELETE | `/hrms/admin/attendance/employees/{id}/face` |
| Daily | GET | `/hrms/admin/attendance/daily-data` |
| Monthly | GET | `/hrms/admin/attendance/monthly-data` |
| DB health | GET | `/hrms/admin/attendance/db-health` |

Local base: `http://127.0.0.1/index.php/...`

### Auth
- Cookie name: `ci_session`
- Obtain after Factor/main-site + HRMS authorized login in browser
- No API key / Bearer for these native routes
- CSRF not required for these attendance employee endpoints under current Filters/App config
- Brand/branch from authorized session; daily/monthly optional filter `branch_id=BH…` is scoped, not an auth bypass

### Postman pack
- `tests/postman/HRMS_Native_Attendance_Session.postman_collection.json`
- `tests/postman/HRMS_Native_Attendance_Session.postman_environment.json`

### Local reference IDs (for filters only)
- Brand: `BR26W3Z5V8AD` (Artic Fox)
- Branch: `BH26NDX76FG5` (Main Factory)
- Sample employee id: `3` (EMP002 Harish Kumar)

## Testing performed
- Read-only: integration URL 404 confirmed
- Read-only: native URLs without cookie → 302 (auth enforced)
- Write tests (register/face) **not** executed against live data
- Face descriptors not invented

## SQL
**No SQL required.**
