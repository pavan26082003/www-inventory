# Travel & Claims changed files

| File | Type | Reason |
| --- | --- | --- |
| `app/Models/HRMS/HRMSFieldTravelBudgetModel.php` | Modified | Additive monthly-claim, claim-line, expense, odometer, review, authorization, and audit logic. |
| `API/V1/HRMS/HRMSFieldOperationsApiController.php` | Modified | Adds guarded monthly-claim JSON endpoints. |
| `app/Config/HRMS_Routes.php` | Modified | Registers primary and compatibility monthly-claim routes. |
| `app/Views/Hrms/pages/field-operations.php` | Modified | Replaces the active Travel & Claims presentation with the three-column monthly-claims workspace. |
| `database/field_operations_travel_claims/01-precheck.sql` | Added | Database precheck. |
| `database/field_operations_travel_claims/02-apply.sql` | Added | Additive reviewed schema. |
| `database/field_operations_travel_claims/03-verify.sql` | Added | Post-apply verification. |
| `database/field_operations_travel_claims/04-rollback.sql` | Added | Guarded zero-row rollback. |
| `tests/hrms/field_operations_travel_claims/run_static_verify.php` | Added | Monthly-claims static contract test. |
| `tests/hrms/field_operations_travel_claims/check_inline_js.js` | Added | Inline JavaScript syntax test. |
| `tests/hrms/run_field_travel_budget_ui_restructure_verify.php` | Modified | Makes the existing legacy-contract assertion accept a meaningful `null` raw-GPS value without changing the response contract. |
| `docs/field_operations/FIELD_OPERATIONS_TRAVEL_CLAIMS_REBUILD_REPORT.md` | Added | Scope, audit, validation, and limitations report. |
| `docs/field_operations/FIELD_OPERATIONS_TRAVEL_CLAIMS_CHANGED_FILES.md` | Added | This exact change inventory. |

No files in Overview, Field Work, Live Tracking, Settings, Tracking API, Attendance, or Finance were modified by this Travel & Claims slice.
