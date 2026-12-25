# HRMS Payroll V3 — Deployment Manifest

**Build date:** 2026-11-21  
**Scope:** HRMS only (no Factor code deploy, no SQL migration required)

---

## A. HRMS production files (deploy)

```
app/Models/HRMS/HRMSPayrollModel.php
app/Services/HRMS/Payroll/StandalonePayrollV2Service.php
API/V1/HRMS/HRMSPayrollApiController.php
API/V1/HRMS/HRMSEmployeesApiController.php
app/Config/HRMS_Routes.php
app/Views/Hrms/pages/employees/details.php
app/Views/Hrms/pages/employees/statutory-salary.php
app/Views/Hrms/pages/payroll/workspace.php
app/Views/Hrms/pages/payroll/process-payroll.php
HRMS_Assets/js/hrms.js
docs/reports/HRMS_Payroll_V3_Integration_Testing_And_Cleanup_Report.md
docs/reports/HRMS_Payroll_V3_End_To_End_Test_Results.md
docs/reports/HRMS_Payroll_V3_Deployment_Manifest.md
```

Optional documentation-only SQL preview (not an auto migration):

```
docs/sql/optional/HRMS_Payroll_V3_Local_Fixture_Cleanup_Preview.sql
```

---

## B. Factor changes

**None.**

---

## C. SQL scripts

| Script | Apply to production? |
|---|---|
| Additive HRMS schema | **Not required** |
| Factor schema | **Not required** |
| Local fixture cleanup preview | **No — local only** |

Do not include SQL in the code deployment ZIP as an automatic runner.

---

## D. Local-only test artifacts (exclude from production ZIP)

```
writable/tests/hrms_payroll_v3_integration_test.php
writable/tests/hrms_payroll_v3_integration_results.json
writable/backups/HRMS_PAYROLL_V3_TEST_20261121_backup_*.json
writable/tmp_*.php
```

---

## E. Do not deploy / do not change

- `.env` / database connection settings  
- Factor banking tables via HRMS SQL  
- Sales / Inventory / Tracking / Customer Support modules  
- Destructive demo-reset UI for ordinary users (already removed earlier)

---

## F. Post-deploy smoke checklist

1. Open `#payroll` → only **This Month** and **History**.  
2. Open an employee → Employee Setup → Salary Structure → confirm expanded components save.  
3. On This Month, confirm readiness reasons for a missing-salary employee and **Open Salary Setup**.  
4. Create a monthly adjustment; recalculate draft; confirm amount appears once.  
5. Confirm payment is blocked when payroll bank destination is missing.  
6. Confirm company statutory policy page still loads for authorized admins at `payroll-company-settings` if needed.
