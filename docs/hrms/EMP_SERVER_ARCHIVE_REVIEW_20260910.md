# Employee Directory server archive review

Reviewed `C:\Users\ADMIN\Desktop\emp.zip` on 2026-09-10.

Archive SHA-256: `6460B5019AEBB7F9649EC78503ACA56D9893F544D9FFC4CF150D02A7C17ADFD4`.

## Result

The uploaded files do not establish the production exception. The exact uploaded server model files successfully build the Employee Directory against the local database: 30 employees, `payload:done`, zero logged failures. The failure therefore depends on a difference not represented by these files, or on different code actually executing on the server (for example cached code).

The supplied browser marker `payload:employees` narrows the failure to `HRMSEmployeeModel::getEmployeesForList()`. It includes schema probes, the employee SQL query, ERP enrichment and employee formatting. It is not a view-rendering stage.

## Comparison with the current local workspace

| File | Finding | Relationship to the reported failure |
|---|---|---|
| `HRMSEmployeesApiController.php` | Exact SHA-256 match | The current controller is present in this archive. |
| `HRMS_Routes.php` | Exact SHA-256 match | No route-file mismatch found. |
| `HRMS_Assets/js/hrms.js` | Exact SHA-256 match | No main JavaScript-file mismatch found. The fetch line reports the backend failure. |
| `HRMSEmployeeModel.php` | Server version lacks the newer schema-probe caching and deduplicated dropdown reads | `getEmployeesForList`, `getErpCommonMaps`, `enrichEmployeeRowsWithErpCommon`, and `formatEmployeeForView` match local exactly. Dropdown changes occur after the reported failure stage; they do not explain this exception. |
| `HRMSBaseModel.php` | Server ERP-brand lookup uses the portable fetch helper; local still calls `get_result()` at that one location | The server version contains a compatibility improvement absent from current local. Blindly replacing it with local would remove that improvement. |
| `HRMSBaseController.php` | Server lacks newer shared diagnostics helpers | The supplied Employee controller uses its own error logger and stage label; it does not call those missing helpers on this Directory path. This mismatch alone does not explain the observed stage. |
| `ERPBaseModel.php` | Role/permission resolution differs from local | Directory enrichment methods match. Do not overwrite shared ERP permission code merely to repair Directory. |
| `HRMS_Assets/js/hrms_09-09-26.js` | Additional older backup JavaScript | The screenshot loads `hrms.js`, not this backup. It is unnecessary for this request, but the archive alone does not establish every server reference to it. |

## Confirmed source risks, not confirmed production causes

### Optional table guards are incomplete

In the uploaded Employee model, the Directory query checks that `hrms_user_settings` exists, then directly selects `profile_photo_path` and uses `id`, `brand_id`, and `user_id`. It does not verify those columns first.

Likewise, the workforce join is enabled by the presence of four tables, then assumes their full column set (including `assignment_type`, `effective_from`, `reports_to_position_id`, and `control_status`). The reconciliation join checks that `hrms_position_bootstrap_reviews` exists, then assumes `classification`, `message`, and its lookup columns.

A partially upgraded server schema can therefore break the employee query even though these table guards pass. Whether a SQL error becomes an exception/500 or a logged empty result depends on the actual mysqli reporting and framework error handling at runtime. The earlier assertion that SQL errors cannot cause this 500 is not sufficiently supported and must not be used to exclude a schema issue.

### ERP result fetching requires mysqlnd

The uploaded `ERPBaseModel::fetchAll()` directly calls `$stmt->get_result()`. A PHP installation lacking mysqlnd cannot use that path. Employee enrichment calls catch `Throwable` and fall back to HRMS data, so this dependency alone is not proven to explain the Directory 500; it can explain failed ERP enrichment.

### Mixed source versions need selective reconciliation

Some server files are older, some identical, and the server HRMS base model contains a portability improvement missing locally. A wholesale replacement of all five PHP files is not justified by this comparison.

## Tests performed

- PHP lint: all six supplied PHP files passed on local PHP 8.2.31.
- Loaded the uploaded `ERPBaseModel`, `HRMSBaseModel`, and `HRMSEmployeeModel` in an isolated CLI process, with local database configuration.
- Both local connections were placed in read-only transactions and rolled back.
- Built brand 1 Directory payload with mysqli strict reporting: PASS, 30 employees, `payload:done`.
- Repeated with mysqli reporting disabled: PASS, 30 employees, `payload:done`.
- Local MySQL: 8.0.46; SQL mode includes `ONLY_FULL_GROUP_BY` and `STRICT_TRANS_TABLES`.
- No production requests, production login, schema changes, application source edits, or employee-data writes.
- Exact PHP 7.4.33 execution and production database structure: not available for this review.

Audit copies and the local CLI probe are in `writable/emp-server-audit-20260910/`. They are review artifacts, not deployment files.

## Next evidence needed without application logs

Run `docs/hrms/EMP_SERVER_READ_ONLY_CHECK_20260910.sql` in the server database manager after selecting the HRMS database. Return the three result sets. They contain database version/settings and table/column metadata only, not employee records.

Also provide the website's PHP version and whether mysqlnd is enabled (from the hosting panel, not necessarily the SSH CLI PHP). The archive does not contain server database configuration, schema, PHP runtime information, or the actual exception message.

No replacement ZIP was produced because no change was proven to fix the live failure from these inputs.
