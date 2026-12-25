# Field Operations — Travel Budget Request completion

The employee budget drawer now collects assignment context, itemized pre-travel estimates, a server-recomputed total, a purpose note, and optional assignment-scoped supporting documents. The request/advance workflow remains separate from monthly post-travel claims and their tracking proofs.

Security: draft uploads are restricted to the logged-in employee's own Field Work, MIME and extension are both checked, files are stored below `WRITEPATH`, only metadata is returned to the browser, and attached documents are rechecked for brand, employee, assignment, and draft ownership inside the submission transaction.

Database change: additive only. Reviewed SQL is in `database/field_operations_travel_budget_request/`; it was not executed. Existing model schema bootstrap creates the same tables for deployments that use it.

## Validation

- PHP lint passed for the model, controller, self-service view, and routes.
- Route discovery confirmed submit, document upload, and document removal routes.
- `tests/hrms/field_operations_travel_budget_request_static_verify.php`: 9/9 passed.
- Existing employee Travel & Claims static verification: 20/20 passed.
- Existing employee self-service inline JavaScript syntax check passed.

Runtime browser/database verification was not run in this pass because no disposable authenticated employee/manager fixtures were available. The reviewed SQL must be approved and applied (or schema bootstrap allowed) before testing uploads on a deployment.

## Changed files

- `app/Models/HRMS/HRMSFieldTravelBudgetModel.php` — additive request-item/document persistence, ownership checks, and server-computed request totals.
- `API/V1/HRMS/HRMSFieldOperationsApiController.php` — authenticated pre-travel document upload/removal endpoints.
- `app/Config/HRMS_Routes.php` — scoped routes for those endpoints.
- `app/Views/Hrms/pages/field-operations-self.php` — itemized request drawer and document draft controls; Monthly Claims unchanged.
- `database/field_operations_travel_budget_request/*.sql` — reviewed, unexecuted migration set.
- `tests/hrms/field_operations_travel_budget_request_static_verify.php` — focused guardrail checks.
