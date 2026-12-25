# Temporary GoldenCore ESS diagnostics

Diagnostic-only patch. The production root cause is still unknown. This patch does not change provisioning SQL, permissions, membership decisions, commit order or reinstatement rules. No SQL migration. Do not import a database. Not deployed automatically.

## Files

- `API/V1/HRMS/HRMSEmployeesApiController.php`
- `app/Services/HRMS/Employees/EmployeeAccessDiagnostics.php` (new)
- `app/Services/HRMS/Employees/EmployeeDigitalAccessService.php`
- `app/Services/ERP/ErpFactorUserProvisionService.php`
- `app/Views/Hrms/pages/employees/details.php`

The existing EmployeeAccessProvisionException protected logger and reference generator are retained unchanged. EmployeeAccessReverificationService is unchanged. The patch assumes the latest consolidated bootstrap/ESS baseline, including those classes, is already installed.

## Deployment and enablement

1. Back up the four existing files above, preserving paths, outside the public web root. Keep your existing server environment configuration. Review against any server changes made after this local baseline.
2. Deploy the five PHP files with exactly the paths in this ZIP. Deploy as one release; if uploading individually, upload the new diagnostics helper first. Do not replace the whole app directory.
3. Keep CodeIgniter in production mode and PHP display_errors disabled. Refresh PHP OPcache using your hosting control panel if necessary.
4. Add these SERVER-SIDE environment settings (or entries in the application's existing private `.env`):

   ```dotenv
   HRMS_ESS_DEBUG_ENABLED=1
   HRMS_ESS_DEBUG_UNTIL="REPLACE_WITH_UTC_EXPIRY"
   ```

   Replace the placeholder with an absolute UTC timestamp such as `YYYY-MM-DDTHH:MM:SSZ`, between now and 24 hours ahead. For a one-hour timestamp on the Linux server:

   ```bash
   date -u -d '+1 hour' '+%Y-%m-%dT%H:%M:%SZ'
   ```

   Copy that output literally into the setting. Do not paste shell syntax into `.env`. Missing, invalid, expired, or more-than-24-hour expiry disables diagnostics. Nothing is enabled in this package; server configuration changes are manual.

5. Sign in normally as GoldenCore Owner ERP user 243. Select GoldenCore and employee 3314, choose Employee Self-Service. Open Chrome DevTools Console and Network; enable Preserve log if desired. Click Save & Enable Access once. Do not repeatedly retry until the result is understood.

## Expected output

Console group: `[HRMS ESS DEBUG] Save Access`.

- Action, requested access level and actual HTTP status.
- Table of checkpoints that actually completed, in execution order (not a predefined success list).
- Failed checkpoint, prepare/bind/execute/lookup/commit operation, safe error categories, actual MySQL errno/SQLSTATE when available, and existing error reference.
- Per-database transaction states and rollback results.
- Network response includes the same allow-listed fields under `data` for unexpected errors, or `data.access_debug` for successful responses/final verification pending.

The exact failed operation is collected inside the ERP provisioner, including nonthrowing MySQLi failures. NULL codes mean the driver/exception did not supply them; they are not guessed. Expected validation/authorization failures retain their existing 4xx responses, not 500s. Their normal UI messages remain available; detailed traces are intended for unexpected provisioning failures.

If the console says diagnostics are unavailable, check expiry, server environment loading, and that the session is the specific authorized owner in GoldenCore. Query-string flags cannot enable it. Successful provisioning reloads the employee page as before.

Copy the diagnostic console object and checkpoint table, or just the diagnostic fields from Network. Do not share cookies, request headers, full employee records, or credentials.

## Security and transaction interpretation

Normal Employee Digital Access authorization must pass first. The diagnostic gate additionally checks the authenticated login_user identity against the server-resolved eFactor/ERP context: ERP owner 243, ERP company 10, HRMS company 10, employee 3314, POST, access level employee. The nested canonical ERP identity and owner grant must match. A different user/company/employee, unauthenticated session, manager-access action or expired switch receives no extra diagnostic fields. No browser parameter is accepted as diagnostic authorization.

Only fixed stage/operation names, safe categories, numeric codes and transaction states are serialized. No raw SQL, parameters, exception messages, exception traces, absolute paths, tokens, cookies, emails or phone numbers are included. Diagnostic responses are marked no-store. The existing protected server log still retains original exceptions.

`committed` is recorded only after commit returns true. `commit_attempted` without confirmation means outcome may be uncertain. Rollback `confirmed` means the driver returned true; `failed` means false or an exception. `not_needed` means no rollback was attempted on that connection by this flow. It does not prove the absence of previously committed records.

Retry safety is conservatively `false / not_established_check_access_first` in detailed diagnostics. Successful rollback alone cannot prove all production tables use transactional engines. This patch does not inspect or change production table engines. Run Check Access and inspect the failure before retrying. ERP/HRMS commits remain separate, with the existing partial-commit handling preserved.

## Validation performed locally

PASS: PHP lint of all five packaged files, using PHP 8.2.31.

PASS: final saved inline employee-view JavaScript extracted and passed to `node --check`.

PASS: temporary InnoDB table tests on local MySQL 8.0.46: new ERP membership creation, repeat save/idempotency, failed membership lookup, failed brand-member INSERT, failed module-grant INSERT, failed role assignment, prepare/bind/execute failures, duplicate key (1062 / 23000), retained substage after intermediate exception wrapping, nonthrowing failure result metadata, and actual rollback return capture. Temporary tables shadowed fixture table names only within the test connection and were dropped with DROP TEMPORARY TABLE; no real employee grants were altered.

PASS: unit checks for disabled/expired/overlong expiry, wrong user/company/employee/method/access level, missing authenticated session, safe payload redaction, first-failure preservation, and simulated rollback false/exception outcomes. These are gate/unit tests, not authenticated HTTP tests.

PASS: frontend tests with mock fetch for success, HTTP 500, disabled diagnostics, invalid JSON and network failure. Checked console grouping, safe field logging, checkpoint table, success reload and failure button recovery.

STATIC ONLY: PHP 7.4 source review/token scan and MySQL 5.7 SQL review. No new SQL or PHP 8-only syntax introduced; mysqli_sql_exception::getSqlState is guarded for older runtimes. This is not execution on PHP 7.4.33/MySQL 5.7.44.

NOT RUN: authenticated production browser request, full controller/session integration, production rollback behaviour and target-version execution. The GoldenCore production failure is not reproduced or fixed by this diagnostic patch.

Local test sources (not deployed in this minimal ZIP):
`tests/employees/run_access_diagnostics.php` and `tests/employees/check_access_diagnostics.js`.

## Disable and rollback

Immediately after collecting evidence, set `HRMS_ESS_DEBUG_ENABLED=0` (or remove both settings). Expiry also disables diagnostics automatically. No browser setting is needed. The generic console group may remain, but sensitive diagnostic fields are no longer returned.

To fully roll back, disable first, restore the four backed-up existing files as one release, then remove the newly added EmployeeAccessDiagnostics.php only after no deployed code references it. Refresh PHP OPcache if required. No database rollback or migration is needed because this patch is instrumentation only; any legitimate access save performed by the user still follows the existing application workflow.
