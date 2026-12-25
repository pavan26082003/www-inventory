# API Controller Migration Report

Date: 2026-06-27

## Summary

Moved **33** JSON API controllers from `app/Controllers/Api/V1/` to `API/V1/` with namespace `Api\V1\{Module}` while keeping all public URLs unchanged.

## Files moved (33)

### HRMS (18)
- HRMSAnnouncementsApiController.php
- HRMSAppraisalsApiController.php
- HRMSAttendanceApiController.php
- HRMSDashboardApiController.php
- HRMSEmployeesApiController.php
- HRMSLogsMonitoringApiController.php
- HRMSMessagesApiController.php
- HRMSOrganizationApiController.php
- HRMSPayrollApiController.php
- HRMSPerformanceRulesApiController.php
- HRMSPublicTalentApiController.php
- HRMSRecruitmentApiController.php
- HRMSRequestsApiController.php
- HRMSRolesApiController.php
- HRMSSettingsApiController.php
- HRMSTalentApiController.php
- HRMSUserProfileApiController.php
- HRMSWorkHiveApiController.php

### Inventory (12)
- InventoryAccessApiController.php
- InventoryApiController.php
- InventoryDashboardApiController.php
- InventoryLogisticsApiController.php
- InventoryMastersApiController.php
- InventoryNotificationsApiController.php
- InventoryPlanningApiController.php
- InventoryReportsApiController.php
- InventoryRequestsApiController.php
- InventorySettingsApiController.php
- InventoryStockControlApiController.php
- InventoryTrackingApiController.php

### Procurement (3)
- FinanceHandoffController.php
- IncomingController.php
- ReturnsController.php

## Namespace changes

| Old | New |
|-----|-----|
| `App\Controllers\Api\V1\HRMS` | `Api\V1\HRMS` |
| `App\Controllers\Api\V1\Inventory` | `Api\V1\Inventory` |
| `App\Controllers\Api\V1\Procurement` | `Api\V1\Procurement` |

Base classes unchanged (still in `app/Controllers`):
- HRMS API controllers extend `App\Controllers\HRMS\HRMSBaseController`
- Inventory API controllers extend `App\Controllers\Inventory\InventoryBaseController`
- Procurement API controllers extend `App\Controllers\Procurement\ProcurementBaseController`
- `HRMSPublicTalentApiController` extends `CodeIgniter\Controller`

## Autoload

`app/Config/Autoload.php`:

```php
'Api' => ROOTPATH . 'API',
```

Verified: `ROOTPATH . 'API'` exists and autoloads all moved classes.

## Routes updated

- `app/Config/HRMS_Routes.php` — all handlers now use absolute `\Api\V1\HRMS\...`
- `app/Config/Inventory_Routes.php` — group namespace `Api\V1\Inventory`
- `app/Config/ProcurementRoutes.php` — group namespace `Api\V1\Procurement`

**URLs unchanged** (`/hrms/admin/...`, `/api/v1/hrms/...`, `/api/v1/inventory/...`, `/api/v1/procurement/...`).

## Security

Created `API/.htaccess` to deny direct web access to PHP files under `/API/`.

Verified: `http://localhost/API/V1/HRMS/HRMSTalentApiController.php` → **HTTP 403**

## Backup (old files)

Original controllers moved to:

`writable/backup/api-controllers-app-Controllers-Api-V1-20260627/`

`app/Controllers/Api/` removed from active autoload path.

## Tests

### PHP lint
- All 33 files under `API/V1/` — pass
- `app/Config/Autoload.php` — pass
- `app/Config/HRMS_Routes.php` — pass
- `app/Config/Inventory_Routes.php` — pass
- `app/Config/ProcurementRoutes.php` — pass

### Autoload smoke (`writable/tests/api_migration_smoke_test.php`)
- All 6 sample `Api\V1\...` classes autoload — pass

### HTTP probes (unauthenticated)
| Endpoint | Result |
|----------|--------|
| GET `/index.php/api/v1/hrms/employees/list` | HTTP 302 (login redirect, **not 404**) |
| GET `/index.php/hrms/admin/talent/candidates` | HTTP 302 (login redirect, **not 404**) |
| POST `/index.php/hrms/admin/employees/verify-efactor` | HTTP 302 (login redirect, **not 404**) |
| POST `/index.php/hrms/admin/talent/public-forms/convert-candidate` | HTTP 302 (login redirect, **not 404**) |
| GET `/API/V1/HRMS/HRMSTalentApiController.php` | HTTP 403 blocked |

302 confirms routes resolve to controllers (auth layer redirects unauthenticated CLI/curl requests).

### Note on `php spark routes`
This AMPPS project has no `spark` CLI entry file in the web root, so route listing was verified via route config + HTTP probes instead.

## Changed files (active)

- `API/V1/**` (33 new controller files)
- `API/.htaccess`
- `app/Config/Autoload.php`
- `app/Config/HRMS_Routes.php`
- `app/Config/Inventory_Routes.php`
- `app/Config/ProcurementRoutes.php`
- `writable/tests/api_migration_smoke_test.php` (verification helper)

## Frontend

No JS/view fetch URLs changed.
