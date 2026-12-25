# HRMS Employee Details, Payroll, and Factor Integration — Current-State Audit

Report date: 2026-11-21  
Scope: local source and local databases only. No application code, routes, configuration, or data was changed.  
Labels: **CONFIRMED FROM SOURCE**, **VERIFIED IN LOCAL DATABASE**, **REQUIRES RUNTIME TEST**, **RECOMMENDATION**.

This report describes the implementation that exists now. The planned ownership split (Factor owns identity, documents, and bank; HRMS owns employment, statutory setup, salary, and payroll) is a target, not the current design.

---

## 1. Executive Summary

Employee Details is already a working profile workspace, but it is not the salary or payroll configuration workspace. Salary assignment, statutory rates, revisions, and payroll runs live in the Payroll module. Documents were recently moved into HRMS tables. Bank accounts are still written by HRMS with direct SQL against Factor tables on the CodeIgniter default connection.

What is already in place:

- The live Employee Details view is `app/Views/Hrms/pages/employees/details.php`, mapped from the `employee-details` and `my-profile` hashes in `HRMSBaseController` (about line 1407). **CONFIRMED FROM SOURCE**.
- That page loads employment, identity, bank, documents, attendance, activity, and a limited payroll insight (released payslips). It does not assign salary. **CONFIRMED FROM SOURCE**.
- Salary structures are saved by `HRMSPayrollModel::saveEmployeeSalaryStructure()` into `hrms_employee_salary_structures`, with PF, ESI, PT, LWF, TDS, and gratuity stored mainly in `statutory_config_json`. **CONFIRMED FROM SOURCE**.
- Payroll picks the active structure whose effective dates cover the payroll month, ordered by `effective_from DESC, id DESC`. Drafts and future-dated structures are excluded by that query. **CONFIRMED FROM SOURCE**. **REQUIRES RUNTIME TEST** for overlapping data.
- New employee document rows and files are stored in `hrms_db`, not Factor. Factor `user_documents` and `user_document_files` are empty locally. **VERIFIED IN LOCAL DATABASE**.

What is incomplete or split:

- Factor HTTP bank and document APIs only list masked metadata. Employee Details does not call them. Saves use direct SQL. **CONFIRMED FROM SOURCE**.
- A Factor user can belong to more than one brand, but payroll-bank purpose rows have no `brand_id`. Primary payroll is per Factor user, not per company. The HRMS salary row can still store a brand-specific `payroll_bank_account_id`. **CONFIRMED FROM SOURCE** and **VERIFIED IN LOCAL DATABASE**.
- Document list queries filter by Factor user id, not by brand, even though new rows store `brand_id`. **CONFIRMED FROM SOURCE**.
- Company statutory settings exist as `hrms_payroll_statutory_settings` (1 local row) but no PHP method reads that table. Calculation uses the salary JSON and hardcoded defaults. **CONFIRMED FROM SOURCE**.
- UAN, ESI number, PAN, and tax regime are text inside the salary JSON. There is no separate employee statutory profile, no PF member id, and no EPS eligibility flag. **CONFIRMED FROM SOURCE**.
- Local HRMS has 56 employee users (37 with a Factor user id), 0 salary structures, 0 document rows, 0 payslips, and 1 payroll run. Factor has 20 bank accounts and 20 purpose rows, and 0 personal documents. **VERIFIED IN LOCAL DATABASE**. Counts are local only and are not production volumes.

Safest later order: extend Factor APIs and company scope for bank and documents first, keep HRMS salary and payroll tables as the calculation source, then move salary assignment UI into Employee Details without rewriting `calculateEmployeePayroll()`. Do not delete `hrms_employee_documents` until a Factor document API can upload, authorize, and stream files.

---

## 2. Current HRMS Architecture

**CONFIRMED FROM SOURCE.**

| Layer | What it does now |
|---|---|
| UI hashes | `HRMSBaseController` maps `employee-details` and `my-profile` to `employees/details`. Payroll hashes map to `payroll/overview`, `payroll/salary-structure`, `payroll/records`, and related pages. |
| HRMS HTTP | `API/V1/HRMS/HRMSEmployeesApiController` renders the page and saves profile, documents, and bank. `API/V1/HRMS/HRMSPayrollApiController` saves salary and runs payroll. |
| HRMS data | `Config\HRMS_Database` connects to `hrms_db`. Models use `hrms_*` tables. |
| Factor data still touched by HRMS | `HRMSEmployeeModel::factorDb()` is `Database::connect('default', false)`. Locally that default database is `factor_db2`. The server default is expected to be a different Factor schema name. The PHP code does not hardcode the schema name. |
| Factor HTTP | `Factor_Routes.php` exposes list/health endpoints for bank and documents. Those endpoints are not the save path used by Employee Details. |

Canonical brand ids are alphanumeric. New document inserts use `FactorOrganizationKey::id()` and reject an empty brand. Bank purpose rows do not store a brand id.

Duplicate page files exist and are not the live map:

- Live: `app/Views/Hrms/pages/employees/details.php`.
- Older partial: `app/Views/Hrms/pages/employee-details.php` (its own header still describes a profile page). It is not the hash target in `HRMSBaseController`. **RECOMMENDATION:** treat it as legacy until a route search proves a second include.

---

## 3. Existing Employee Details Screens

Live file: `app/Views/Hrms/pages/employees/details.php`.  
Page load: `HRMSEmployeesApiController::employee_details()` calls `page("employee-details")`, which calls `getEmployeeDetailsPayload()`. **CONFIRMED FROM SOURCE**.

Tabs present in the live view (around lines 2354–2389):

| Section | What a user sees | What can be edited | APIs / models | Scope | Status |
|---|---|---|---|---|---|
| Overview | Profile summary, open setup items, links into other tabs | Navigation only | Payload from `getEmployeeDetailsPayload()` | HRMS employee row, brand-scoped | Working UI. **REQUIRES RUNTIME TEST** of every open-item link. |
| Employment | Job, dates, department, status, lifecycle | HR with employee manage permission. Own profile uses a different save URL | `HRMSEmployeesApiController` lifecycle/employment saves; `hrms_users` | Brand-scoped HRMS employee | Working form. |
| HR Insights | Attendance, leave, appraisals, released payslips, employee-relations counts when permitted | Links out. Payslip download goes to `hrms/admin/payroll/my-payslip-download/{id}` | Payroll payslip query inside the details payload | Brand + employee | Partial. Shows released payslips. Does not assign salary. |
| Identity & Access | Factor link state, login identity | Link action when `can_link_identity` | Factor user id on `hrms_users.factor_user_id` | Employee row points at a global Factor user | Working when a Factor user is linked. 37 of 56 local HRMS users have `factor_user_id`. **VERIFIED IN LOCAL DATABASE**. |
| Bank & Payroll | Masked accounts, payroll purpose, verification | Edit only when a Factor identity is linked and the user has bank-change or factor-asset permission | `saveFactorBankAccount()` → `HRMSEmployeeModel::saveFactorUserBankAccount()` writes Factor `user_bank_accounts` and `user_bank_account_purposes` | Account is per Factor user, not per brand | Working save path. Company isolation is not in the purpose table. See section 5. |
| Documents | Type, status, upload, preview | Upload when identity is linked and document permission allows it | `saveFactorDocument()` → HRMS tables `hrms_employee_documents` and `hrms_employee_document_files` | Row stores `brand_id` and `factor_user_id`. List query does not filter brand | Upload path exists. Local tables are empty. Preview/download **REQUIRES RUNTIME TEST**. |
| Attendance & Face | Attendance summary and face/photo actions when permitted | Photo/face actions behind attendance permission | Attendance models and storage | Brand + employee | Present in the tab list. Face enrollment success **REQUIRES RUNTIME TEST**. |
| Activity | Recent employee activity | Read-only | Activity payload | Brand + employee | Display section. Completeness **REQUIRES RUNTIME TEST**. |

Salary assignment is not a tab on this page. A search of the details view finds payslip links and bank account type “salary”, not the salary structure form.

Permissions are computed in the view from HRMS module permissions: attendance, appraisals, payroll view, employee relations, identity, bank, documents, and link-identity. Own-profile and HR save URLs differ. **CONFIRMED FROM SOURCE**. **REQUIRES RUNTIME TEST** against each role.

### Employee creation and Factor link

An HRMS employee is `hrms_users` with `user_type = 'employee'`, `brand_id`, and optional `factor_user_id`. Payroll eligibility in `getPayrollEligibleEmployees()` and `getStandalonePayrollReadinessEmployees()` requires that row, a joining/exit window, and an **active** salary structure effective for the month. Bank details are attached after the query and do not block eligibility (`HRMSPayrollModel` around lines 4313–4368). **CONFIRMED FROM SOURCE**.

The link is consistent only when `hrms_users.factor_user_id` is set. Employees without it cannot use the Factor-backed bank form. Documents now also require a brand id on insert. Branch scope is on the HRMS employee/department data, not on Factor bank purposes.

---

## 4. Existing Documents Workflow

### Tables

**VERIFIED IN LOCAL DATABASE** (`hrms_db` and `factor_db2`):

| Table | Database | Exact row count |
|---|---|---|
| `hrms_employee_documents` | hrms_db | 0 |
| `hrms_employee_document_files` | hrms_db | 0 |
| `user_documents` | factor_db2 | 0 |
| `user_document_files` | factor_db2 | 0 |
| `user_document_types` | factor_db2 | 14 (information_schema estimate; types catalog) |

HRMS document columns include `document_uuid`, `brand_id` (varchar), `factor_user_id`, type code/name, number hash and last4, `document_text_json`, verification fields, `source_module`, `source_reference_type`, `source_reference_id`, `is_primary`, `status`, `deleted`. **VERIFIED IN LOCAL DATABASE**.

### Lifecycle that the code implements

**CONFIRMED FROM SOURCE** in `HRMSEmployeeModel`:

1. Upload: `HRMSEmployeesApiController::saveFactorDocument()` sets `brand_id` from the HRMS session, then `saveFactorUserDocument()`.
2. Store metadata: insert/update `hrms_employee_documents` through `hrmsDocumentDb()` (`HRMS_Database::ci()`).
3. Store bytes: `HRMSStorageService::webFiles()` plus `employeeDocumentKey`, written as `label_YmdHis_hash.ext.php` with the recruitment-style PHP shield, under `{FCPATH}/files/hrms/employees/{brandId}/documents/{factorUserId}/{documentUuid}/`.
4. Retrieve: `getFactorUserDocuments()` and `getFactorUserDocumentFile()` read the HRMS tables. SQL aliases `factor_user_id AS user_id`.
5. Stream: the employees API allow-list includes `hrms/employees/{brand}/documents/{factorUserId}/` and older prefixes `users/{id}/hrms/employee-master/employment-documents/` and `users/{id}/hrms/personal_docs/`. The shield is stripped before the mime check.
6. Verify: columns `verification_status`, `verified_at`, `rejection_reason` exist. Whether the details UI exposes a full verifier **REQUIRES RUNTIME TEST**.
7. Replace: a new file row can be added for a document. A formal version chain is not a separate table.
8. Archive: `deleted` and `status` columns exist. A dedicated archive workflow was not found as a separate module.

`hrmsDocumentTablesReady()` checks both HRMS tables. If they are missing, the message is: “HRMS employee document tables are missing. Run the employee document update on hrms_db.”

Recruitment and talent onboarding also call `saveFactorUserDocument()` after setting `brand_id` (`HRMSTalentApiController`, `RecruitmentOnboardingApiController`). They share this HRMS document store. **CONFIRMED FROM SOURCE**.

### Brand isolation gap

New rows store `brand_id`. The list and file queries filter by `factor_user_id` and do not add `brand_id`. If the same Factor user later has documents for two companies, a list call can return both. **CONFIRMED FROM SOURCE**. **RECOMMENDATION:** filter every read and stream by the session brand before any Factor migration.

### Factor document API

`FactorDocumentsApiController` and `FactorDocumentService` list metadata. The service requires the actor to be that user or a brand owner. The list SQL in the Factor documents model reads Factor `user_documents` by `user_id` and is not brand-scoped. It does not upload, replace, or stream bytes. Employee Details does not call it. **CONFIRMED FROM SOURCE**.

Replacing the HRMS document model with the current Factor API, without UI changes, is not possible. The UI posts to HRMS save/stream endpoints. Factor’s API cannot accept the file or enforce company file access.

### Can the HRMS tables stay during a later migration?

Yes. They are the only document store the HRMS UI writes. Locally they are empty, so there is no local document payload to copy. Production may differ; this audit did not read production. Dependencies that would break if the tables were dropped: `saveFactorUserDocument()`, `getFactorUserDocuments()`, `getFactorUserDocumentFile()`, employee details upload, talent/onboarding document save, and the stream allow-list. **RECOMMENDATION:** do not drop them until Factor can store the file, the brand, the Factor user, verification, and an authorized download.

---

## 5. Existing Bank Details Workflow

**CONFIRMED FROM SOURCE** unless noted.

| Step | Where it happens |
|---|---|
| Create / update | `HRMSEmployeeModel::saveFactorUserBankAccount()` (about lines 1890–2020). Direct insert/update on Factor `user_bank_accounts`. |
| Account number | Stored as hash, last4, masked, and encrypted columns. The audit did not read those values. |
| Verification | `verification_status` on the Factor account (`verified`, `rejected`, or pending). Set by the HRMS save, not by a separate Factor workflow. |
| Payroll purpose | Optional Factor table `user_bank_account_purposes`. Purpose code `payroll`. Columns: `user_id`, `bank_account_id`, `purpose_code`, `is_primary`, `is_enabled`, `effective_from`, `effective_to`. **No `brand_id`.** **VERIFIED IN LOCAL DATABASE**. |
| Primary flag | Setting primary clears `is_primary` for every payroll purpose of that Factor user, across all companies. |
| Delete | Soft-delete on `user_bank_accounts` and disable purposes. `deleteFactorUserBankAccount()`. |
| Payroll read | `HRMSPayrollModel::getPayrollBankAccountsForHrmsEmployees()` (about lines 912–978) selects Factor accounts for the employees’ `factor_user_id` values. Masked fields only in that SELECT. |
| Brand-specific choice | `hrms_employee_salary_structures.payroll_bank_account_id` points at a Factor account id for that HRMS employee (brand-scoped user). Readiness uses that id when picking an account. |
| Historical snapshot | Payroll item generation should be checked before assuming the paid account number is frozen. The salary row stores the account id, not a copy of the account number. **REQUIRES RUNTIME TEST** on a locked run. |

Local Factor counts: 20 `user_bank_accounts`, 20 `user_bank_account_purposes`. **VERIFIED IN LOCAL DATABASE**. No account numbers are included here.

### Multi-brand scenario

One Factor user, two companies:

- Bank accounts are owned by `user_id` only. Both companies’ HR users who can open that identity see the same account list, because the loader is `getFactorUserBankAccounts($factorUserId)` without a brand predicate.
- Primary payroll purpose is also per user, not per company.
- Each HRMS employee row can still store a different `payroll_bank_account_id` on its salary structure. That is the only brand-specific selection found.
- **RECOMMENDATION:** a future Factor API needs company-scoped payroll destination, separate from the user’s global account book. HRMS should stop updating `user_bank_account_purposes.is_primary` globally.

### Direct SQL, not the Factor bank API

`FactorBankApiController::listAccounts` and `FactorBankService` return masked lists for the actor or brand owner. They do not create accounts. HRMS bank save never calls them. **CONFIRMED FROM SOURCE**.

---

## 6. PF / ESI / Statutory Implementation

Statutory values used by payroll are saved with the salary structure, not in an employee statutory profile.

`HRMSPayrollModel::saveEmployeeSalaryStructure()` (about lines 1278–1322) writes `statutory_config_json` and flag columns `pf_enabled`, `esi_enabled`, `professional_tax_enabled`, `tds_enabled`. Defaults when the form omits a rate:

| Item | Stored | Used by calculation | Gap |
|---|---|---|---|
| PF applicability | `pf_enabled` | `calculatePf()` returns 0 when the flag is empty | Implemented as a flag on the salary row |
| PF employee / employer rate | JSON, default 12 and 12 | `calculatePf()` applies both rates to the same base | Implemented. Not a statutory-law engine |
| PF ceiling | JSON, default 15000, off unless `pf_ceiling_enabled` | Applied when the flag is on | Implemented as a simple cap |
| PF base | `basic_da` (basic + DA), `gross`, or `custom` | `calculatePf()` | DA comes from `statutory_config_json.salary_da_amount` |
| UAN | JSON text field | Stored, not used in the amount math | Enrollment text only |
| PF member id | Not present | — | Missing |
| EPS eligibility | Not present | — | Missing |
| VPF | JSON rate or monthly amount, requires PF enabled | `calculateVpf()` | Implemented as a flat rule |
| ESI applicability | `esi_enabled` | `calculateEsi()` | Flag on the salary row |
| ESI number | JSON text | Not used in the amount | Enrollment text only |
| ESI rates | Default 0.75 and 3.25 | Applied to earned gross | Implemented |
| ESI wage limit | Default 21000; if earned gross is above the limit, both sides become 0 | `calculateEsi()` | Simple threshold, not a contribution-period rule |
| Professional tax | Flag plus JSON monthly amount, default 200, state text default “Andhra Pradesh” | Flat `calculateProfessionalTax()` | Not a state slab engine |
| LWF | JSON enabled flag and two amounts | `calculateLwf()` does not check a salary-row flag | Partial. Amounts only |
| TDS | `tds_enabled`, monthly amount, annual income text, PAN, regime default `new`, declaration flag | `calculateTds()` returns the monthly amount only | Not an income-tax computation |
| Gratuity | JSON enabled and rate default 4.81 | `calculateGratuity()` is `basic * rate / 100` | A monthly provision figure, not a settlement under the Payment of Gratuity Act |
| Statutory bonus | JSON enabled and monthly amount | `calculateStatutoryBonus()` copies that amount to employee bonus and employer provision | Flat amount |

`calculateEmployeePayroll()` (about line 3238) calls these helpers. Employer PF is an employer-side component (`employer_pf`), separate from the employee deduction. **CONFIRMED FROM SOURCE**. Whether CTC on the form includes employer cost depends on the amounts the UI sends as `monthly_ctc` versus `monthly_gross`. The model stores both. **REQUIRES RUNTIME TEST** on the salary form totals.

Company table `hrms_payroll_statutory_settings` has brand, effective dates, PF/ESI/PT/TDS columns, and `config_json`. One local row exists. The only PHP reference is the table-name map in `HRMSPayrollModel`. No method loads it into `calculatePf()` or the salary save. **CONFIRMED FROM SOURCE**. **VERIFIED IN LOCAL DATABASE**.

These flags are not legal compliance. They are inputs to arithmetic in `HRMSPayrollModel`. Nothing in this audit verifies PF, ESI, PT, or TDS against a statute.

---

## 7. Salary Structure and Revisions

UI: `app/Views/Hrms/pages/payroll/salary-structure.php`.  
Save: `HRMSPayrollModel::saveEmployeeSalaryStructure()`.  
Routes: payroll salary-structure routes in `app/Config/HRMS_Routes.php` (admin and non-admin groups). **CONFIRMED FROM SOURCE**.

### Where data lives

| Data | Table | Notes |
|---|---|---|
| Component catalog | `hrms_payroll_component_definitions` | 19 local rows. Definitions, not employee amounts |
| Templates | `hrms_salary_templates`, `hrms_salary_template_components` | 2 templates, 18 component rows locally |
| Employee assignment | `hrms_employee_salary_structures` | 0 local rows. Brand + `user_id` (HRMS user) |
| Employee components | `hrms_employee_salary_components` | 0 local rows |
| Statutory and eligibility | columns plus `statutory_config_json` and `component_config_json` on the structure | No separate statutory profile |

### Answers to the calculation questions

1. Component definitions: `hrms_payroll_component_definitions`, with in-code defaults in `HRMSPayrollModel` when the catalog is built (employer PF is one of those definitions, around line 875).
2. Assignments: `hrms_employee_salary_structures` and `hrms_employee_salary_components`.
3. Earnings and deductions: structure amounts plus `calculateEmployeePayroll()`, then attendance/payable-day inputs during draft generation.
4. Employer contributions: calculated separately (`employer_pf`, ESI employer, LWF employer, gratuity provision). They are not the same fields as employee deductions.
5. CTC versus gross: both `monthly_ctc` and `monthly_gross` are stored. The form decides the numbers. The model does not recompute CTC from a legal definition.
6. Revision: the request may send `revision_of_id`. There is **no** `revision_of_id` column on `hrms_employee_salary_structures`. **VERIFIED IN LOCAL DATABASE** (column absent from the key-column list). On create, the code sets the previous row’s `effective_to` to the day before the new `effective_from`, inside a transaction (about lines 1409–1424). History is “multiple rows with effective dates,” not a revision foreign key.
7. Payroll selection: `getPayrollEligibleEmployees()` and `getStandalonePayrollReadinessEmployees()` join the structure where `status = 'active'`, `effective_from` is on or before the month boundary (using joining date when later), and `effective_to` is null or on/after that boundary, `ORDER BY effective_from DESC, id DESC LIMIT 1`. **CONFIRMED FROM SOURCE** (readiness query about lines 4342–4348).
8. Multiple revisions: the latest effective active row for that month wins. A later id does not win if its `effective_from` is outside the month.
9. Future-dated active rows do not match a current month when `effective_from` is after the month boundary. Draft rows are excluded by `status = 'active'`.
10. Locked or paid months block salary edits that overlap those months inside `saveEmployeeSalaryStructure()`. A later revision does not rewrite a locked run by itself. **REQUIRES RUNTIME TEST** to confirm a locked item keeps its stored component amounts.

This is an effective-date resolver. It is not “latest id only.”

The salary page reads `user_id` or `employee_id` from the query string and `sessionStorage` key `hrms_salary_preselect_user_id` (salary-structure.php around lines 3355–3363). Employee Details does not currently navigate there with that parameter. **CONFIRMED FROM SOURCE**.

---

## 8. Payroll Processing and Records

**CONFIRMED FROM SOURCE** from `HRMS_Routes.php` and `HRMSPayrollModel`.

| Step | Exists? | Implementation |
|---|---|---|
| Salary setup | Yes | Salary structure page and `saveEmployeeSalaryStructure()` |
| Readiness | Yes | `getStandalonePayrollReadinessEmployees()`. Salary and attendance are required for the workforce query. Missing bank is informational and does not block the draft |
| Payroll period | Yes | Month start through month end on `hrms_payroll_runs` |
| Inclusion | Yes | Active employees, joining/exit window, exit-exclusion SQL, active effective salary |
| Attendance / LOP | Partial | `hrms_monthly_attendance_summaries` is joined. 0 local rows. How unpaid days change gross **REQUIRES RUNTIME TEST** inside `calculateEmployeePayroll()` |
| Draft | Yes | `generatePayrollDraft()` |
| Review / approve / lock | Yes | Routes for review, approve, lock |
| Payslip | Yes | `hrms_payslips`. 0 local rows. Employee Details links released payslips to the download route |
| Records | Yes | `payroll/records` view and run item tables |
| Bank destination | Partial | Display and salary-structure account id. Not an eligibility gate |
| Finance export | Routes exist | `hrms_payroll_erp_exports` and finance callback routes. Export success **REQUIRES RUNTIME TEST** |
| Exit settlement | Exit cases table exists | `hrms_exit_v2_cases` has 0 local rows. Payroll eligibility calls `ExitPayrollEligibility::notExcludedSql()`. Full settlement math was not traced as part of the salary form |

Local payroll counts: 1 `hrms_payroll_runs`, 0 run items, 0 payslips, 0 adjustments, 0 monthly attendance summaries. **VERIFIED IN LOCAL DATABASE**.

Employee Details cannot open the salary form for that employee. It can open released payslips when HR Insights is permitted. Payroll records pages must be checked at runtime to see whether an `employee_id` query is honored. The salary page does honor `user_id`. **REQUIRES RUNTIME TEST** for the records page.

Salary configuration (structure rows) and finalized payroll (run items, components, payslips) are different tables. Editing a structure is blocked for overlapping locked/paid months, but historical items are their own rows.

---

## 9. Factor APIs and Direct SQL Dependencies

### Factor HTTP that exists

`app/Config/Factor_Routes.php` about lines 26–29:

- GET bank health, GET/POST bank list.
- GET documents health, GET/POST documents list.

Auth on the services: API access plus the actor must be the user or the brand owner. Responses are masked metadata. No create, update, verify, upload, or file stream. No service-principal path was found in these two controllers. **CONFIRMED FROM SOURCE**.

### Direct Factor SQL from HRMS

| Method | Tables | Operation |
|---|---|---|
| `HRMSEmployeeModel::factorDb()` | CodeIgniter default connection | All Factor SQL below |
| `getFactorUserBankAccounts()` | `user_bank_accounts`, `user_bank_account_purposes` | Read |
| `saveFactorUserBankAccount()` | same | Insert/update, including global primary reset |
| `deleteFactorUserBankAccount()` | same | Soft-delete |
| `HRMSPayrollModel::getPayrollBankAccountsForHrmsEmployees()` | same | Read masked payroll accounts |
| Document type lookup | `user_document_types` | Read, with a hardcoded fallback list |
| `insertFactorAssetLog()` | `user_asset_verification_logs` | Insert, failure is swallowed |
| Document metadata | Not Factor anymore | HRMS tables |

**RECOMMENDATION (not implemented):**

| Current SQL | Future HTTP replacement |
|---|---|
| Bank list | Extend Factor bank API: list by user, mask numbers, filter by caller’s company permission |
| Bank save / verify | New Factor command API. HRMS must not write `user_bank_accounts` |
| Primary payroll | New company-scoped destination API. Do not reuse global `is_primary` |
| Payroll bank lookup | Authorized read of the destination selected for that brand |
| Document types | Factor catalog API |
| Asset log | Factor audit API, or keep an HRMS audit row if Factor logging is optional |
| Documents | Keep HRMS tables until Factor upload, brand scope, and authorized download exist |

---

## 10. Database Tables and Ownership Matrix

Schema below was checked on the local Ampps MySQL. `TABLE_ROWS` from information_schema is approximate; exact `COUNT(*)` is shown where it was run. No PAN, UAN, salary amounts, account numbers, or document bodies were selected.

Proposed owner is the target architecture. It is not a statement that the code already works that way.

| Data entity | Database | Table | Key fields | Read by | Written by | Proposed owner | Migration required? |
|---|---|---|---|---|---|---|---|
| HRMS employee | hrms_db | `hrms_users` | `id`, `brand_id`, `factor_user_id`, `user_type`, joining/exit | Employee and payroll models | HRMS employee APIs | HRMS | No. Keep. 56 rows, 37 with Factor id |
| Factor identity | factor_db2 | `users` | `id` | HRMS via `factor_user_id` | Factor (not HRMS employee create) | Factor | No copy. Link only |
| Bank account | factor_db2 | `user_bank_accounts` | `id`, `user_id`, masked/hash columns, `verification_status` | HRMS employee + payroll models, direct SQL | `saveFactorUserBankAccount()` | Factor | API cutover. 20 rows. Do not export numbers into this report |
| Payroll purpose | factor_db2 | `user_bank_account_purposes` | `user_id`, `bank_account_id`, `purpose_code`, `is_primary`. No brand | Same | Same, global primary update | Factor, but needs a company key that does not exist | Yes, model change. 20 rows |
| Salary payroll account pointer | hrms_db | `hrms_employee_salary_structures.payroll_bank_account_id` | HRMS user + brand | Payroll readiness | Salary save | HRMS pointer to Factor account | Keep as a snapshot id. 0 local salary rows |
| Document header | hrms_db | `hrms_employee_documents` | `brand_id`, `factor_user_id`, uuid, verification | `getFactorUserDocuments()` | `saveFactorUserDocument()` | Target is Factor. Current owner is HRMS | Later, after APIs. 0 local rows |
| Document file | hrms_db | `hrms_employee_document_files` | FK to document, storage key | File getter | File save | Same as header | Same. 0 local rows. Bytes under `files/hrms/employees/` |
| Factor documents (legacy) | factor_db2 | `user_documents`, `user_document_files` | `user_id` | Factor document service only | Not used by current HRMS save | Factor | Empty locally. Do not assume production is empty |
| Document types | factor_db2 | `user_document_types` | type catalog | HRMS fallback read | Factor | Factor | Catalog API. About 14 types |
| Company statutory defaults | hrms_db | `hrms_payroll_statutory_settings` | `brand_id`, effective dates, PF/ESI percents | No PHP reader found | Unknown writer (row exists) | HRMS | Decide whether payroll should read it. 1 row |
| Component definitions | hrms_db | `hrms_payroll_component_definitions` | component key | Payroll model | Payroll setup | HRMS | No. 19 rows |
| Salary templates | hrms_db | `hrms_salary_templates`, `hrms_salary_template_components` | brand, template id | Salary page | Payroll setup | HRMS | No. 2 / 18 rows |
| Employee salary | hrms_db | `hrms_employee_salary_structures` | `brand_id`, `user_id`, effective dates, `status`, statutory JSON | Payroll eligibility | `saveEmployeeSalaryStructure()` | HRMS | No move to Factor. 0 rows |
| Salary lines | hrms_db | `hrms_employee_salary_components` | structure id | Payroll | Salary save | HRMS | No. 0 rows |
| Payroll runs | hrms_db | `hrms_payroll_runs` | brand, month, status | Payroll pages | `generatePayrollDraft()` and lock/approve | HRMS | No. 1 row |
| Run employees | hrms_db | `hrms_payroll_run_items` | run, user | Payroll | Draft generation | HRMS | No. 0 rows |
| Run components | hrms_db | `hrms_payroll_run_item_components` | item id | Payslip | Draft generation | HRMS | No. 0 rows |
| Payslips | hrms_db | `hrms_payslips` | item, release state | Employee details insight, download route | Payroll | HRMS | No. 0 rows |
| Attendance input | hrms_db | `hrms_monthly_attendance_summaries` | brand, user, month | Readiness and draft | Attendance payroll sync | HRMS | No. 0 rows |
| Adjustments | hrms_db | `hrms_payroll_adjustments` | brand, month, user | Payroll | Payroll adjustments | HRMS | No. 0 rows |
| Exit cases | hrms_db | `hrms_exit_v2_cases` | employee | Exit module; payroll exclusion SQL | Exit module | HRMS | No, for this audit. 0 rows |

Foreign keys: HRMS document files reference HRMS documents. Salary and payroll reference `hrms_users.id` plus `brand_id`. Bank purpose references Factor `user_id` and `user_bank_accounts.id` with no brand. That is the multi-brand isolation gap.

---

## 11. Current End-to-End Workflow

1. Factor user exists in Factor `users`.
2. HRMS creates or links `hrms_users` for a brand. `factor_user_id` is optional and missing on 19 of 56 local employees.
3. Employment fields are edited on Employee Details.
4. Documents, if uploaded, go to HRMS tables and `files/hrms/employees/{brand}/...`. Local document tables are empty, so this path is unproven with data. **REQUIRES RUNTIME TEST**.
5. Bank accounts are written to Factor by direct SQL. Payroll purpose primary is global per Factor user.
6. Salary is assigned on the Payroll salary page, not Employee Details. Statutory text and rates are saved on that same form.
7. Payroll readiness lists employees with an effective active salary. Bank status is a label.
8. Draft, review, approve, and lock write payroll run tables.
9. Released payslips can show under HR Insights. Salary history does not.

---

## 12. Proposed Target Workflow Comparison

| Proposed step | Current state | Feasible without a calculation rewrite? |
|---|---|---|
| 1. Link Factor user | Partial. Column exists. Not required for the HRMS row | Yes |
| 2. Employment | Employee Details employment tab | Keep |
| 3. Documents uploaded and verified | HRMS store. Verification columns exist. Factor API cannot replace it yet | UI can stay. Storage owner cannot move until Factor APIs exist |
| 4. Bank and per-company payroll destination | Bank save works. Per-company destination is only `payroll_bank_account_id` on the salary row | Needs a Factor API and a purpose model change |
| 5. PF/ESI/PT/LWF applicability | On the salary form, not Employee Details. Company settings table is unused | UI can move. Keep `saveEmployeeSalaryStructure()` |
| 6–7. Assign and activate salary | Payroll salary page. Draft vs active and effective dates already exist | Move the form. Do not fork the calculator |
| 8. Payroll readiness | Payroll overview / readiness query | Employee Details can call the same query later |
| 9. Payroll run | Payroll module | Leave it there |
| 10. Payslips in Employee Details | Released payslips already linked | Extend, do not duplicate payslip storage |

Documents, bank, and statutory setup can be drafted independently. Payroll inclusion already requires an active effective salary and an employment window. It does not require a verified bank. **RECOMMENDATION:** keep that rule so onboarding is not blocked by bank verification, and show readiness as separate checks.

---

## 13. Confirmed Bugs and Gaps

| ID | Severity | Current behavior | Expected (target) | Root cause | Evidence | Risk | Correction | SQL? |
|---|---|---|---|---|---|---|---|---|
| GAP-01 | High | HRMS writes Factor bank tables on the default connection | Factor HTTP API is authoritative | `saveFactorUserBankAccount()`, `deleteFactorUserBankAccount()`, payroll bank SELECT | Security boundary bypass; server DB name depends on CI default | Add Factor commands; switch HRMS to the client | No, until a purpose column is added |
| GAP-02 | High | Payroll purpose has no brand. Primary reset is per Factor user | Each company picks its own payroll account | Purpose insert about lines 1975–1991; schema has no `brand_id` | Cross-company primary change | Company-scoped destination | Likely yes, in Factor |
| GAP-03 | High | Document list is by `factor_user_id` only | Brand-scoped documents | `getFactorUserDocuments()` / file getter | Cross-company document visibility if one person works for two brands | Add brand predicate on every read and stream | No |
| GAP-04 | Medium | Factor document and bank APIs cannot upload, update, or download | APIs cover the operations HRMS now does in SQL | `Factor_Routes.php`, both API controllers | Cannot turn off direct SQL | Extend APIs before cutover | No |
| GAP-05 | Medium | `hrms_payroll_statutory_settings` is never read | One company rule set, employee overrides | Table map line 11 is the only reference | Operators may edit a table payroll ignores | Wire it in or stop presenting it as active | No |
| GAP-06 | Medium | UAN, PAN, ESI number live only inside salary JSON. No PF member id, no EPS flag | Stable employee statutory profile | `statutory_config_json` in `saveEmployeeSalaryStructure()` | Revision can duplicate or drop identifiers | Keep identifiers on the employee, rates on the structure | Maybe |
| GAP-07 | Medium | Salary UI is only under Payroll | Employee Details is the setup workspace | No salary form in `employees/details.php` | Two places to learn; easy to miss | Reuse salary-structure form and APIs | No |
| GAP-08 | Low | `revision_of_id` is a request field, not a column | Traceable revision chain | Save closes the prior `effective_to` and inserts a new row | History depends on dates only | Optional column later. Do not block payroll | Optional |
| GAP-09 | Low | Legacy `pages/employee-details.php` still in the tree | One profile implementation | Hash map points at `employees/details` | Edits to the wrong file | Confirm unused, then archive | No |
| GAP-10 | Low | TDS, PT, gratuity, and bonus are flat amounts or a single rate | Not claimed as statutory engines | `calculateTds()`, `calculateProfessionalTax()`, `calculateGratuity()` | False confidence in compliance | Label them as configured amounts | No |
| GAP-11 | Info | Local document and salary tables are empty | n/a | Counts above | Migration volume is unknown for production | Repeat counts on the server before cleanup | No |

GAP-01, GAP-02, and GAP-03 are confirmed from source and schema. They are not labeled as production incidents. Payroll arithmetic and payslip download remain **REQUIRES RUNTIME TEST**.

---

## 14. Data Migration Risks

Non-executable design only.

### Documents

- Local HRMS document tables and Factor document tables are empty. There is no local file set to move. Production must be counted before any copy.
- Preserve: `document_uuid`, `brand_id`, `factor_user_id`, type code, number hash/last4 (not the full number in logs), dates, verification, source module/reference, file storage key, checksum if present, and the shielded file bytes.
- Factor API must grow: create, replace, verify, brand scope, and authorized download. Current list API is not enough.
- Map HRMS `id` to a new Factor document id. Keep `document_uuid` stable so downloads can be reconciled.
- Company ownership is the HRMS `brand_id`. Factor `user_documents` as currently queried is user-scoped. A straight copy would drop company isolation unless the Factor table gains a brand key.
- Idempotency: upsert by `document_uuid`. Do not insert a second file row when the checksum matches.
- Cutover: dual-read HRMS first, then Factor, for one brand. Compare counts and checksums. Only then switch the HRMS model to an HTTP adapter. The Employee Details form can keep its current fields.
- Rollback: leave HRMS tables and files in place. The adapter can read HRMS again.
- Do not drop `hrms_employee_documents` until: brand filter is in production, Factor download is authorized, checksums match, and talent/onboarding writers are switched.

### Bank

- Do not copy account numbers into HRMS. They already live in Factor (20 local accounts).
- Preserve Factor account ids. HRMS salary rows store `payroll_bank_account_id`. Those ids must remain valid.
- Add a company payroll destination rather than overloading global `is_primary`.
- Historical payroll: before cleanup, confirm locked run items store the paid snapshot (masked account or account id). If they only point at a live account, freezing that snapshot is a prerequisite. **REQUIRES RUNTIME TEST**.
- HRMS code change is limited to `saveFactorUserBankAccount()`, `deleteFactorUserBankAccount()`, `getFactorUserBankAccounts()`, and `getPayrollBankAccountsForHrmsEmployees()`.

### Salary and payroll

- Do not migrate salary, statutory JSON, runs, or payslips to Factor. They are HRMS-owned.
- Empty local salary tables mean this environment cannot prove revision history. Use a brand with real structures on the server for that test.

---

## 15. Recommended Implementation Phases

Each phase is a recommendation. Nothing here is implemented.

| Phase | Work | Depends on | Acceptance |
|---|---|---|---|
| 0 | Leave calculation and tables as they are | — | This report reviewed |
| 1 | Brand filter on HRMS document read and stream | None | Same Factor user, two brands, each list returns only that brand |
| 2 | Factor bank API: list, create, verify, company payroll destination | Factor schema decision for brand on purpose | HRMS employee bank page works with HTTP only. Direct SQL methods unused |
| 3 | Factor document API: upload, metadata, verify, authorized file | Phase 1 so current rows are brand-safe | One pilot brand dual-reads. Checksums match |
| 4 | HRMS client adapter behind the existing employee document and bank methods | Phases 2–3 | Employee Details UI unchanged |
| 5 | Employee statutory identifiers (UAN, ESI, PAN) separate from salary revision JSON | Product decision | New salary revision does not require retyping UAN |
| 6 | Move salary assign/revise UI into Employee Details | Phase 5 optional | Same `saveEmployeeSalaryStructure()` and effective-date rules |
| 7 | Readiness panel on Employee Details | Phase 6 | Checks for identity, documents, bank destination, statutory flags, active salary. Bank still does not block draft |
| 8 | Payslip and payroll history links that pass `user_id` | None, can start early | Records page filters to that employee |
| 9 | Production counts, dual-read sign-off, then stop writing HRMS document tables | Phases 3–4 | Rollback still possible |
| 10 | Archive legacy `employee-details.php` after proving it is unreferenced | None | One profile view |

Phases 1 and 8 can proceed without Factor API work. Phases 2 and 3 block the ownership move. Phase 6 must not start a second salary calculator.

---

## 16. Exact Files Likely to Change

When implementation is approved later. Not changed by this audit.

| Area | Files |
|---|---|
| Document brand filter and future adapter | `app/Models/HRMS/HRMSEmployeeModel.php` (`getFactorUserDocuments`, `getFactorUserDocumentFile`, `saveFactorUserDocument`, `saveFactorDocumentFile`) |
| Bank direct SQL removal | Same model (`getFactorUserBankAccounts`, `saveFactorUserBankAccount`, `deleteFactorUserBankAccount`); `app/Models/HRMS/HRMSPayrollModel.php` (`getPayrollBankAccountsForHrmsEmployees`) |
| Employee Details UI | `app/Views/Hrms/pages/employees/details.php` |
| Salary UI relocation | `app/Views/Hrms/pages/payroll/salary-structure.php`; payroll section of `app/Config/HRMS_Routes.php` |
| API orchestration | `API/V1/HRMS/HRMSEmployeesApiController.php`, `API/V1/HRMS/HRMSPayrollApiController.php` |
| Talent/onboarding writers | `API/V1/HRMS/HRMSTalentApiController.php`, `API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php` |
| Storage | `app/Services/HRMS/HRMSStorageService.php`, `app/Services/Storage/FileStorageService.php` |
| Factor APIs to extend | `API/V1/Factor/FactorBankApiController.php`, `API/V1/Factor/FactorDocumentsApiController.php`, `app/Services/Factor/FactorBankService.php`, `app/Services/Factor/FactorDocumentService.php`, `app/Config/Factor_Routes.php` |
| Statutory calculation, only if company defaults are wired | `app/Models/HRMS/HRMSPayrollModel.php` (`calculatePf`, `calculateEsi`, `calculateProfessionalTax`, `calculateLwf`, `calculateTds`, `calculateGratuity`, `saveEmployeeSalaryStructure`) |
| Legacy page | `app/Views/Hrms/pages/employee-details.php` (confirm unused before any archive) |

Do not change `app/Config/Database.php`, `app/Config/HRMS_Database.php`, or Tracking contracts for this program.

---

## 17. Open Architectural Decisions

1. Should company payroll destination be a new Factor table (brand + user + bank account) or a `brand_id` column on `user_bank_account_purposes`? The current primary flag cannot represent two companies.
2. Should employee documents move to Factor at all while HRMS already has brand, verification, and shielded files? The target says yes. The current Factor API cannot do it yet. An adapter is only worth building after upload and download exist.
3. Should UAN, PAN, ESI number, and tax regime stay inside `statutory_config_json` or move to an HRMS employee statutory row that salary revisions reference?
4. Should `hrms_payroll_statutory_settings` become the company default that employee salary JSON overrides, or should that table be treated as unused?
5. Is missing bank allowed to remain non-blocking for payroll draft (current code) once Employee Details shows a readiness checklist?
6. Must a salary revision copy statutory identifiers automatically when those identifiers remain inside the JSON?
7. Is `pages/employee-details.php` referenced by any include outside the hash map? This audit did not find a hash route. A final unused-file check is still required before deletion.

---

## 18. Testing and Verification Requirements

Do these on a non-production brand. Do not print full account numbers, PAN, or UAN in tickets.

1. Open Employee Details as owner, HR, manager, and the employee. Confirm each tab’s edit buttons match the permission flags.
2. Upload a document, preview it, replace it, and download it. Confirm the file is under `files/hrms/employees/{brand}/documents/{factorUserId}/` and is not served as raw PHP.
3. With one Factor user linked to two HRMS brands, confirm whether each brand’s document list is isolated (expected fail until GAP-03 is fixed).
4. Save two bank accounts and mark each primary from two brands. Confirm whether the other brand’s primary flips (expected fail until GAP-02 is fixed).
5. Assign a salary with PF and ESI on, a future `effective_from`, and a draft. Run readiness for the current month. The future and draft rows must not be selected.
6. Revise an active salary. Confirm the previous `effective_to` is the day before the new start, and a locked month still shows the old run-item amounts.
7. Generate a draft with and without a bank account. Bank absence must not drop the employee (current rule).
8. Open a released payslip from HR Insights and confirm the download route checks brand and employee.
9. After any future API cutover: dual-read counts, checksum match, and a rollback read against HRMS tables.

---

## Evidence index

| Claim | How it was established |
|---|---|
| Live profile view | `app/Controllers/HRMS/HRMSBaseController.php` maps `employee-details` to `employees/details` |
| Tabs and payslip link | `app/Views/Hrms/pages/employees/details.php` |
| Document persistence | `HRMSEmployeeModel` HRMS document methods; local `COUNT(*)` = 0 |
| Bank direct SQL and global primary | `saveFactorUserBankAccount()`; purpose columns from `information_schema` |
| Effective-date salary pick | `getStandalonePayrollReadinessEmployees()` SQL |
| Statutory math | `calculatePf`, `calculateEsi`, `calculateProfessionalTax`, `calculateLwf`, `calculateTds`, `calculateGratuity` |
| Unused company statutory table | Repo search finds only the table-name map; local table has 1 row |
| Factor APIs are list-only | `app/Config/Factor_Routes.php` and the Factor bank/document controllers |
| Local volumes | Read-only `COUNT(*)` on `hrms_db` and `factor_db2` on 2026-11-21. Not production |
