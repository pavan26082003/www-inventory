# Employee Master Changed Files

Date: 2026-07-25  
Scope classification: Employee Master remediation, Employee-only UI fixes, repeatable Employee audit tests, and audit documentation.

## Exact changed-file list

| # | File | Change | Reason | Scope | Before SHA-256 | After SHA-256 |
|---:|---|---|---|---|---|---|
| 1 | `API/V1/HRMS/Employees/EmployeeBaseApiController.php` | Modified | Remove the legacy `users.view` fallback that bypassed Employee identity-verification intent. | Employee API | `67176698e3c5bc161995421625e40e3b65143c5b386f75d1a83de311d256ac05` | `8e024787a7b1c13f09c780b5f423d5aedab28a2ff8d9f35bcd317046f6d57ac2` |
| 2 | `API/V1/HRMS/HRMSEmployeesApiController.php` | Modified | Apply one Factor-asset guard, enforce route/form ownership, issue/clear verification grants, use existing Employee permissions for administrator scope, and return generic exception responses. | Employee API | `7d6f192309bf5bfbcdafcd2ab47041bdd53955e93af8c4b6624eecc42e448cc2` | `aed4ac7b5dffb03509237a23804bc5d6a62be7667b9066ac29f00677f837d151` |
| 3 | `app/Models/HRMS/HRMSEmployeeModel.php` | Modified | Keep Factor bank/document exception details in internal logs and return generic model errors. | Employee model | `403f273536b2764129d608740b521f999a4c29ee64db055a1f28d7263d4974e4` | `4146636a4a0932faa4b377b4ee830dad72d2a787f7e35581e2d293f445aaa0c1` |
| 4 | `app/Services/HRMS/Employees/EmployeePermissionResolver.php` | Modified | Map identity verification and Factor-asset management to installed `users.create`/`users.edit`/`users.update` permissions and remove view-only access. | Employee service | `7f4199f11f67c878dfbbc709b4fa1a84deb62a2df5a0ca3d9cf0f640787f9825` | `7ee611fd915ae4aac7b185764e6a946a0e24ea91d839a3ffc8bea349d2dceb1d` |
| 5 | `app/Services/HRMS/Employees/EmployeeFactorAssetAccessService.php` | Added | Central brand/actor/Factor authorization, current-brand linkage checks, 15-minute verification grants, expiry, and grant clearing. | Employee service | — | `20fbc3ff86a673dd208ed20add2f2e02a099492715db40187aa618c24ef2bbeb` |
| 6 | `app/Views/HRMS/pages/employees/list.php` | Modified | Focus the visible Personal Details control when Add/Edit opens and restore focus when the modal closes. | Employee UI | `05b39af5ad2554127983d0b5cdd8895dc6c3200d9ca01d5aa1689423e964be30` | `b1b61a1439e499138b1e382e967a7a955ce333373a48369514afc2bf3f944a50` |
| 7 | `app/Views/HRMS/pages/employees/organization.php` | Modified | Prevent stale asynchronous Organization callbacks from writing into a page removed by shell navigation. | Employee UI | `402307fddd4d7c7dfa6aab26ec9dd787fa265ebfd8b3e7f3114fa62839970fed` | `c2f693bb15fb68bda2711c467e9d373c61c85642d5395c619cd48607f698a380` |
| 8 | `tests/employees/run_employee_master_audit.php` | Added | Repeatable, bcrypt-protected, brand-aware fixture harness with recovery cleanup, read-only invariant snapshot, 49 tests, synthetic GPS/photo evidence, and guaranteed reverse-order cleanup. | Employee test | — | `1def450d83ffaf3cec23ac7fc2f9958f0ebaf29967d9c4d9befe5be671c00e82` |
| 9 | `docs/employees/EMPLOYEE_MASTER_TEST_REPORT.md` | Added | Requested audit environment, baseline, test results, browser evidence, fixes, limitations, external findings, and cleanup decision. | Audit report | — | `cea2624aecef1376dedf9eff213f7eba794f18559caa78add37547f60a6f878d` |
| 10 | `docs/employees/EMPLOYEE_MASTER_CHANGED_FILES.md` | Added | Requested exact changed-file manifest. | Audit report | — | Self-referential; current hash is supplied in the final handoff |

## Scope verification

- Baseline manifest paths checked: **372**.
- Modified pre-existing baseline files: **6**, all Employee Master files shown above.
- New implementation/test/report files: **4**, all shown above.
- Recruitment changes: **none**.
- Exit changes: **none**.
- Appraisals changes: **none**.
- Payroll changes: **none**.
- Attendance changes: **none**.
- Assets changes: **none**.
- Finance changes: **none**.
- Shared HRMS shell/assets changes: **none**.
- Shared route/configuration changes: **none**.
- Database schema or product data changes: **none**.
- Reviewed SQL files: **not created because no database change is required**.

No concurrent or unrelated source change was detected by the before/after scoped manifest comparison, and none is claimed here.

## Hash note

A file cannot contain its own final SHA-256 without changing that hash. For that reason, the current SHA-256 of this manifest is intentionally reported in the final handoff after the file is closed; every other file's exact before/after hash is recorded above.
