# Recruitment Setup Overview Root Cause

Captured before application-logic modification on 2026-07-31.

## Exact exception

- Class: PHP compile-time fatal `Error`
- Message: `Access level to App\Models\HRMS\Recruitment\RecruitmentSetupModel::hasColumn() must be protected (as in class App\Models\HRMS\Recruitment\RecruitmentBaseModel) or weaker`
- Source: `app/Models/HRMS/Recruitment/RecruitmentSetupModel.php`
- Active line at capture: 621
- Latest occurrences: 2026-07-31 12:40:16 and 12:40:21 Asia/Calcutta
- Referer: `http://localhost/index.php/hrms/admin`
- Evidence: `C:\Program Files\Ampps\apache\logs\error.log`, copied before repair to `writable/backups/recruitment-setup-overview-fix-20260731-130048/logs/apache-error.log`

## Root cause

`RecruitmentSetupModel` extends `RecruitmentBaseModel`. The base class already declares:

```php
protected function hasColumn(string $table, string $column): bool
```

The child model redeclared the same method as `private`. PHP forbids reducing an inherited method's visibility. The class therefore failed while PHP was loading it, before `overview()` or its section-level exception handling could execute. This is why the endpoint returned HTTP 500 regardless of Setup table contents.

## Stack-trace summary

No application stack was emitted because this is a class-declaration/inheritance fatal. Runtime resolution reached `RecruitmentSetupApiController::getSetupModel()`, autoloaded `App\Models\HRMS\Recruitment\RecruitmentSetupModel`, and PHP aborted while validating the child method visibility against `RecruitmentBaseModel`.

## Query/dependency finding

There is no failing SQL query for the primary 500. The fatal occurs before model construction and before the first database query. MySQL schema inspection confirmed all 15 Setup/application-form support tables audited for this request exist in `hrms_db`.

## Active resolution

- Route: `GET hrms/admin/recruitment/setup/overview`
- Route file: `app/Config/HRMS_Routes.php:685`
- Controller: `C:\Program Files\Ampps\www\API\V1\HRMS\Recruitment\RecruitmentSetupApiController.php`
- Model: `C:\Program Files\Ampps\www\app\Models\HRMS\Recruitment\RecruitmentSetupModel.php`
- View: `C:\Program Files\Ampps\www\app\Views\Hrms\pages\recruitment\setup.php`
- API PSR-4 mapping: root `index.php` maps namespace `Api` to `C:\Program Files\Ampps\www\API`
- Application PSR-4 mapping: CodeIgniter `App` namespace resolves to `C:\Program Files\Ampps\www\app`

The inactive `app_19-05-26` tree and files under `writable/backup` are historical/backup duplicates and are not loaded by the deployed entry point.
