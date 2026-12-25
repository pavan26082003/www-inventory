# HRMS Employee Details and Factor Migration — Implementation Report

Date: 2026-11-21  
Local only. Production databases were not migrated.

## 1. Summary

Employee Details is now the place that holds documents, bank details, statutory profile, salary assignment, salary history, and payroll history for one employee. Payroll remains the company processing module. Salary calculation is still `HRMSPayrollModel::calculateEmployeePayroll()` and `saveEmployeeSalaryStructure()`. There is no second calculator.

Factor now owns bank writes and document writes through `api/v1/factor` HTTP endpoints. HRMS employee, payroll, performance, and finance-bridge bank lookups call that API with the server API key. They no longer query `user_bank_accounts` or HRMS document tables for those flows.

Company payroll destination is a new Factor table, `user_bank_payroll_destinations`. Changing Brand A does not update Brand B. Global `user_bank_account_purposes.is_primary` is no longer written by HRMS.

Employee PF, ESI, PAN, UAN, and related enrollment fields are stored on `hrms_employee_statutory_profiles`, not inside each salary revision. Payroll reads an effective `hrms_payroll_statutory_settings` row for rates, then the ready employee profile for applicability and identifiers.

## 2. What was verified

| Check | Result |
|---|---|
| PHP syntax of edited files | Passed with `php -l` |
| Routes | `php spark routes` lists the new Factor bank, document, and statutory routes |
| Missing API key | HTTP 401 |
| Bank create | HTTP 200. Verification stayed `pending` even though the request asked for verified |
| Payroll destination for the actor's brand | Saved and read back |
| Destination for a brand the actor does not belong to | HTTP 403 |
| A second brand row for the same account | Brand A destination id stayed the same |
| Company document create, PNG upload, authorized preview | HTTP 200. Preview bytes matched a PNG header |
| Same document listed with another brand id | Not returned |
| Browser walkthrough of Employee Details | Not run |
| Payroll draft with attendance | Not run. Local salary and attendance tables are empty |
| Production migration | Not run |

The local CLI is PHP 8.2. The new code avoids PHP 8-only syntax (union types, `match`, named arguments, constructor promotion, nullsafe operator).

## 3. Factor API endpoints

Existing list and health routes remain. Added:

- `POST api/v1/factor/bank/get`
- `POST api/v1/factor/bank/save`
- `POST api/v1/factor/bank/archive`
- `POST api/v1/factor/bank/verify`
- `POST api/v1/factor/bank/destination`
- `GET|POST api/v1/factor/bank/destination/current`
- `GET|POST api/v1/factor/documents/types`
- `POST api/v1/factor/documents/save`
- `POST api/v1/factor/documents/upload`
- `POST api/v1/factor/documents/file`
- `POST api/v1/factor/documents/verify`
- `POST api/v1/factor/documents/archive`

The same paths exist under `api/factor`. Callers send `X-API-Key`. The acting Factor user must be the person, the brand owner, or a brand member with an active `hrms` or `payroll` module grant. Company destination and company documents also require brand membership. List responses are masked. Saving an account does not mark it verified.

## 4. HRMS endpoints

- `POST hrms/admin/employees/{id}/statutory/save`
- `POST api/v1/hrms/employees/{id}/statutory/save`

Existing bank, document, and `hrms/admin/payroll/salary-structure/save` routes are reused. Salary save from Employee Details posts to the existing payroll save. The payroll salary page no longer saves an employee structure; edit, revise, assign, and deep links open Employee Details on the Salary & Payroll tab.

## 5. Schema

Factor, `docs/sql/factor_company_bank_documents_20261121.sql`:

- New table `user_bank_payroll_destinations` (`user_id`, `brand_id`, `bank_account_id`, `purpose_code`, `effective_from`, `effective_to`, `is_active`, actors, timestamps).
- `user_documents.brand_id`, `visibility_scope` (`personal` or `company`), `hrms_user_id`.

HRMS, `docs/sql/hrms_employee_statutory_profile_20261121.sql`:

- `hrms_employee_statutory_profiles`
- `hrms_employee_statutory_audit` (identifiers are not copied into the audit JSON)

Both scripts were applied to the local Ampps databases. `hrms_employee_documents` and `hrms_employee_document_files` were not dropped.

Optional file `docs/sql/optional_local_demo_cleanup_20261121.sql` contains no deletes.

## 6. Ownership after this change

| Data | Owner | Access |
|---|---|---|
| Bank accounts and company payroll destination | Factor | HRMS HTTP client |
| Personal and company documents and files | Factor, under `files/factor/documents/` with a PHP shield and `.htaccess` deny | HRMS HTTP client, then the existing HRMS download route |
| Employment, statutory profile, salary, payroll, payslips | HRMS | Unchanged tables |

Files are not given a public URL. Preview goes through the authorized Factor read and the existing HRMS stream, which now accepts the API's base64 content.

## 7. Payroll behavior

`overlayStatutorySources()` runs inside `calculateEmployeePayroll()` before the existing PF, ESI, PT, LWF, TDS, gratuity, and bonus helpers.

Order:

1. Effective active `hrms_payroll_statutory_settings` row for the brand and month supplies rates and can turn a statutory flag off.
2. A `ready` or `active` employee statutory profile supplies applicability and identifiers.
3. The salary structure still supplies amounts and component JSON.
4. The previous numeric fallbacks inside `calculatePf()` and `calculateEsi()` remain only when neither company settings nor the structure provided a rate.

Locked payroll is unchanged: `generatePayrollDraft()` still refuses a locked or paid run before calculation. Salary save still blocks an overlap with a finalized month.

Professional tax, monthly TDS, and gratuity remain configured amounts. They are not described as statutory-compliant engines.

## 8. Employee Details

`app/Views/Hrms/pages/employees/details.php` tab order:

Overview, Employment, Identity & Access, Documents, Bank Details, Statutory & Tax, Salary & Payroll, HR Insights, Attendance & Face, Activity.

Overview shows a derived payroll setup status when the viewer can see compensation. It is not a set of manual checkboxes. Missing bank is a warning. Missing employment or an active salary is blocking for eligibility display. Salary draft save does not require a bank account.

Salary assign and revise post `user_id` for the open employee, gross, basic, HRA, and a balancing allowance, with draft or active status. A revision keeps the previous row and sets `revision_of_id`. History and processed payroll rows are read from the existing payroll tables.

Employees can view compensation when `can_view_compensation` is set. Activating statutory rules or salary requires `can_manage_compensation`, which is false on one's own profile. Department scope alone does not grant compensation access.

## 9. Files

New:

- `app/Services/Factor/FactorSensitiveCipher.php`
- `app/Models/Factor/FactorBankDestinationModel.php`
- `app/Services/HRMS/FactorAssetContext.php`
- `app/Services/HRMS/FactorAssetHttpClient.php`
- `app/Models/HRMS/HRMSFactorAssetApi.php`
- `app/Services/HRMS/HRMSStatutoryProfileService.php`
- `app/Views/Hrms/pages/employees/statutory-salary.php`
- `app/Views/Hrms/pages/employees/payroll-readiness.php`
- `docs/sql/factor_company_bank_documents_20261121.sql`
- `docs/sql/hrms_employee_statutory_profile_20261121.sql`
- `docs/sql/optional_local_demo_cleanup_20261121.sql`

Changed:

- `API/V1/Factor/FactorBankApiController.php`
- `API/V1/Factor/FactorDocumentsApiController.php`
- `app/Services/Factor/FactorBankService.php`
- `app/Services/Factor/FactorDocumentService.php`
- `app/Models/Factor/FactorBankAccountModel.php`
- `app/Models/Factor/FactorDocumentModel.php`
- `app/Config/Factor_Routes.php`
- `app/Models/HRMS/HRMSEmployeeModel.php`
- `app/Models/HRMS/HRMSPayrollModel.php`
- `app/Models/HRMS/Performance/PerformanceModel.php`
- `app/Services/HRMS/HrmsFinancePayrollBridgeService.php`
- `API/V1/HRMS/HRMSEmployeesApiController.php`
- `app/Controllers/HRMS/HRMSBaseController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/employees/details.php`
- `app/Views/Hrms/pages/payroll/salary-structure.php`

`app/Config/Database.php` and `app/Config/HRMS_Database.php` were not modified.

## 10. Deployment order

1. Apply `docs/sql/factor_company_bank_documents_20261121.sql` on the Factor database. Skip the `ALTER` lines if those columns already exist.
2. Apply `docs/sql/hrms_employee_statutory_profile_20261121.sql` on the HRMS database.
3. Deploy the PHP, view, and route files listed above.
4. Confirm the web server can reach its own `index.php/api/v1/factor` URL and that `MAIN_USER_API_KEY` or `FACTOR_API_KEY` is set for both the Factor controllers and the HRMS client.
5. Confirm an encryption key is available to `Config\App::$encryption_key` or `HRMS_BANK_ENCRYPTION_KEY`. New account numbers cannot be stored without it.
6. Do not run the optional cleanup file as a drop. HRMS document tables stay until this environment's Talent and Recruitment uploads have been observed on Factor.

## 11. Known limitations

- `HRMSEmployeeModel::insertFactorAssetLog()` still inserts into Factor `user_asset_verification_logs` when that table exists. Bank and document saves no longer call it.
- The finance payroll bridge now sends the Factor account id and masked fields. It no longer copies `account_number_encrypted` into the ERP request.
- HRMS document tables are unused by the employee, talent, and recruitment save path, which now calls Factor. The tables are still present.
- Local payroll math was not executed because there is no salary structure or attendance summary to calculate.
- Employee Details was not clicked through in a browser in this pass.
- Company statutory rates apply only when an active settings row covers the payroll month. The local row starts on 2026-05-01.
- Flat professional tax, TDS, and gratuity figures are unchanged in meaning.
