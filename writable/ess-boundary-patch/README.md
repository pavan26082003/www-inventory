# GoldenCore ESS call-boundary diagnostics — 23 October 2026

Upload-only temporary diagnostic patch. It adds markers around ERP provisioner loading and entry, plus a safe PHP error subtype. It does not change ERP provisioning SQL, permissions, membership decisions, or employee data. No migration or `.env` change is required. The production root cause remains unconfirmed.

## Deployment

The ZIP contains only these changed PHP files, with their exact server paths:

- `app/Services/HRMS/Employees/EmployeeAccessDiagnostics.php`
- `app/Services/HRMS/Employees/EmployeeDigitalAccessService.php`
- `app/Services/ERP/ErpFactorUserProvisionService.php`

Back up the server copies of all three files, then upload all three from the ZIP. Keep the previously deployed employee-access controller and profile view; they already return diagnostic JSON and print the checkpoint table plus `exception_category` in Chrome DevTools. Clear or reload PHP OPcache using your hosting control panel or PHP service after upload, particularly if timestamp validation is disabled. Do not enable development mode.

The switch is inside EmployeeAccessDiagnostics.php. It is fixed to expire at **2026-10-25 00:00:00 UTC**. Only the authenticated eFactor session for GoldenCore ERP Owner 243, ERP/HRMS company 10, employee 3314, POST Employee Self-Service, and the normal Employee Digital Access authorization can receive details. Browser parameters cannot enable it. Restore the backed-up files after diagnosis to remove it sooner.

## One request

Open employee 3314 as Owner 243, select Employee Self-Service, open Chrome DevTools Console and Network, then click Save & Enable Access once. Copy the `completed_stages`, `failed_stage`, `operation`, `exception_category`, reference, and rollback fields from the response. Do not share request headers, cookies, full employee records or tokens.

The new completed markers are:

1. `erp_provisioner_class_loading`
2. `erp_provisioner_construction`
3. `erp_provisioner_method_entry`
4. `erp_provisioner_operations_entry`
5. `erp_identity_checkpoint_entered`

They mark actual entry or completed loading; `erp_identity_confirmation` is still completed only after the identity query succeeds. Thus the earlier absence of `erp_identity_confirmation` in a **completed-only** table did not prove the method was never entered.

If loading fails, expect `failed_stage=erp_provisioner_class_loading`; if construction fails, expect `failed_stage=erp_provisioner_construction`. A completed construction marker without method/operations markers points to a call or deployed-version mismatch. `exception_category` uses fixed values such as `class_not_found`, `undefined_method`, `argument_count_error`, `type_error`, or `parse_error` when identifiable. Raw PHP messages, paths and traces are never returned. The existing protected error reference is preserved.

If the new markers are entirely absent after upload, verify that all three files reached the correct path and clear OPcache. The result alone cannot distinguish an old deployed file from stale OPcache; compare server file hashes with the ZIP if needed.

## Validation and limits

- PHP lint passed for all three files on local PHP 8.2.
- Existing HRMS token scan: 413 PHP files, zero PHP 8-only constructs detected; PHP 7.4 runtime execution remains unverified.
- 57 local assertions passed, including authenticated-scope restrictions, the five safe PHP subtypes, new provisioner entry markers, ERP failure paths, and redaction. Local temporary InnoDB tables were used for provisioning tests; no real ERP grants were changed.
- No authenticated production request, server OPcache inspection, or PHP 7.4/MySQL 5.7 runtime test was available locally.

## Rollback

Restore the three backed-up PHP files as a set and clear OPcache. No database rollback is required for this diagnostic-only patch. If an authorized Save action succeeds during testing, its legitimate access changes are handled through the normal HRMS workflow, not by restoring code files.
