# HRMS Payslip Management

Payslip Management is a section inside the existing Payroll workspace. It does not add a sidebar module and it does not recalculate salary. Official PDFs are built from the saved payroll-run item and its component rows.

## Navigation

Payroll stays one sidebar entry. Inside the workspace the sections are:

1. This Month
2. Payslips
3. History

This Month no longer shows Generate or Release in the register toolbar. Those actions are **Manage Payslips**, which opens the Payslips section for the selected period. History has **View Payslips** on each run. The period is kept in the page URL. A `run_id` is kept only when it belongs to that period.

Deep link: `hrms/admin/page/payroll?payroll_section=payslips&month=YYYY-MM-01&run_id={id}`

## Page

The Payslips section shows:

- Period control from the workspace header, plus a run selector when the month has more than one run.
- Four counts from saved rows: employees in the run, payslips with a generated or released document, released payslips, and rows that are not generated or failed.
- Classic, Modern, and Compact miniatures. Choosing one saves it on that payroll run. **Save company default** stores the brand preference.
- A searchable register with preview, generate, download, and release.
- Bulk generate, release, and ZIP. The server checks brand, run, payment, and employee membership. One failed PDF does not remove payslips already written in that request.

Preview opens in a centered dialog. It is not stored as a payslip.

## Templates

`app/Services/HRMS/Payroll/PayslipTemplateRenderer.php` renders all three from one data contract: company name, period, employee snapshot, attendance snapshot, earnings, employee deductions, employer contributions, gross, deductions, and net. Amounts use Indian grouping and an amount in words. Employer contributions are not added into employee deductions.

Changing the template changes layout only. Released HTML and PDF files are not rewritten.

## Generation and release

Official generation requires a run that is no longer `draft` or `calculated`, and a payment status of `paid` or `partially_paid`. That matches the existing rule that payment can be recorded only after the run is finalized. A calculated run can be previewed. The preview is watermarked **DRAFT — NOT FOR RELEASE** and is not inserted into `hrms_payslips`.

Generation updates the existing payslip row for that run item. A second request reuses the file when the template marker matches and the PDF is still on disk. A `released` row is never replaced.

Release still requires run payment status `paid`, a generated PDF, and a paid run item. Release is a separate action from generation. Employees can open a payslip only through the existing released-and-owned checks (`getReleasedPayslipDetailForEmployee` and the my-payslip routes).

## Company identity

The payslip name comes from `FactorApiV1Client::brands()` for the signed-in actor. HRMS does not query Factor tables for this. That response does not include a company address or a logo URL, so those are left blank rather than invented. The generated HTML snapshot keeps the name used at generation time.

## Storage and audit

PDFs stay on the private HRMS storage key used by `PayrollPayslipDocumentService`. Downloads go through authenticated routes. ZIP export writes a temp file under `writable/cache/payslip-zips`, sends it, and deletes it. If PHP has no `ZipArchive` extension, the same download is written as a stored (uncompressed) ZIP.

Audit events `payslips.generated` and `payslips.released` record the actor, counts, and template. When the metadata columns exist, each payslip also stores `template_key`, `template_version`, and `document_sha256`.

## Schema

`docs/sql/optional/HRMS_Payslip_Template_Metadata.sql` is idempotent and HRMS-only. It adds:

- `hrms_payroll_payslip_preferences` (one default template per brand)
- `hrms_payroll_runs.payslip_template_key`
- `hrms_payslips.template_key`, `template_version`, `document_sha256`

It was applied on the local `hrms_db` only. It is not part of the code ZIP.

## Files

Application files:

- `app/Services/HRMS/Payroll/PayslipTemplateRenderer.php` (new)
- `app/Views/Hrms/pages/payroll/payslips.php` (new)
- `app/Views/Hrms/pages/payroll/workspace.php`
- `app/Views/Hrms/pages/payroll/process-payroll.php`
- `app/Models/HRMS/HRMSPayrollModel.php`
- `API/V1/HRMS/HRMSPayrollApiController.php`
- `app/Config/HRMS_Routes.php`

Routes added, both under the HRMS admin prefix and the payroll route group:

- `POST hrms/admin/payroll/payslip-template`
- `GET hrms/admin/payroll/payslip-preview`
- `GET hrms/admin/payroll/payslip-zip/{runId}`

Existing generate, release, download, and employee my-payslip routes stay. Generate and release accept an optional `user_ids` list.

SQL, not in the code package:

- `docs/sql/optional/HRMS_Payslip_Template_Metadata.sql`

## Production file list

Deploy the seven application files above. Apply the SQL on the HRMS database before administrators save a template. Do not deploy this report, the test script, `.env`, or storage files.

## Limitations

- Factor's brands payload used here has no address and no logo. Payslips show the brand display name only.
- `hrms_payslips.status` already allows `void`. This work does not add a revoke action.
- Payment confirmation remains required before official generation and release, because that is the current payroll policy: payment is allowed only after finalization, and slips are allowed only after payment.
- The signed-in Payroll screen was not clicked in a browser. The app redirected to the sign-in page. Template HTML, PDF generation, release, and ZIP were tested from the local database instead. See the test report.
