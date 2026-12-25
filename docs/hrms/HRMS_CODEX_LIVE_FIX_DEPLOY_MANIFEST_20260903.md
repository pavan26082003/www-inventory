# HRMS Corrected Deployment Manifest — 2026-09-03

## Purpose

This is the changed-path deployment manifest for the reported Employee Directory, Daily Attendance, My Profile Self Check-In, and HRMS shell logo failures. It does not include database dumps, Recruitment, Exit, Appraisals, Payroll, Finance, Assets, shared authentication, or the external Tracking implementation.

## Uploaded archive finding

`C:\Users\ADMIN\Desktop\HRMS_latest.zip` has SHA-256 `B9AE3848FEAEAA0BCA2A72258AD56CD333C412DC630569B94BBE30A1BC30B622` and contains 554 files. Every file is below the wrapper folder `HRMS_Inventory_V4/`.

The archive is not safe for direct extraction at the CodeIgniter project root:

- `HRMS_Inventory_V4/Models/...` must be `app/Models/...`.
- `HRMS_Inventory_V4/Views/...` must be `app/Views/...`.
- `HRMS_Inventory_V4/Config/...` must be `app/Config/...`.
- `HRMS_Inventory_V4/Services/...` must be `app/Services/...`.
- `HRMS_Inventory_V4/Assets/HRMS_Assets/...` must be `HRMS_Assets/...`.
- Only the inner `API/...` name matches a project-root family, but the outer wrapper still prevents replacement.

Therefore a normal “extract into website root” operation creates a parallel `HRMS_Inventory_V4` tree and does not replace the active application files. The archive also contains four full database exports and many unrelated module files; none should be imported or merged for this stabilization.

## Deploy artifact

Use only `HRMS_CODEX_LIVE_FIX_DEPLOY_20260903.zip`. Its first path segment is `API`, `app`, or `HRMS_Assets`; there is no wrapper directory.

| Server-relative path | SHA-256 | Reason |
|---|---|---|
| `API/V1/HRMS/HRMSEmployeesApiController.php` | `B1E05BE1D95F74F88DA0C97FF5DA75F0AA6C4C8CDBDA3216F526728B17B47607` | Current Employee Directory controller and portable result handling. |
| `API/V1/HRMS/HRMSAttendanceApiController.php` | `2CB819B124FF60D4552E079AAB35402E56EFD51F052943B95B07CD3749C8E3E1` | Current Daily Attendance response implementation. |
| `API/V1/HRMS/HRMSSelfAttendanceApiController.php` | `086C4135CBD53F0A4A17994B2227E036BFFDA0961CE744F23C9D31368724DA29` | Self-attendance validation, safe errors, and evidence handling. |
| `app/Models/HRMS/HRMSBaseModel.php` | `374AE10995FA392BEA0D646600F3862983FDF046695891F68942C6A8F6F1DB35` | mysqlnd-independent result fetching used by Employee Directory. |
| `app/Models/HRMS/HRMSEmployeeModel.php` | `0526BE712FD69B0FC2A8C54595D2072788269DC0D483DE1AD1E48B3D86A6924A` | Employee Directory optional-schema guards. |
| `app/Models/HRMS/HRMSSelfAttendanceModel.php` | `D623DA2172B94C92CF363BA6C7AD33098253205419E98511865B50A56C6C6E31` | Schema-aware attendance transaction and daily-row persistence. |
| `app/Views/Hrms/pages/index.php` | `1F9D444D21A312F194B17E77ABC2E124539C5FBD6AB46F5B640A34E0C17C4F95` | Correct Linux-case-sensitive EFactor logo URL. |
| `app/Views/Hrms/pages/employees/list.php` | `229EDABC3BA0750CD9D2D12B3146B9AB07816541634918F73DAFE5ED281608CA` | Safe Employee Directory bootstrap JSON and active UI. |
| `app/Views/Hrms/pages/employees/details.php` | `35AC8EA25BCACF1A2039E243C7975A697F687209AFABFE2028864265C24A2B8F` | Supplies the CSRF name/hash on all My Profile writes, including GPS/photo punch. |
| `app/Views/Hrms/pages/attendance/daily.php` | `FE24EE9E25B2165FD822913D19DA640B0EE61516ED8444A0AF410F90F078F35F` | Keeps loading HRMS rows when optional external sync returns 403. |
| `app/Config/HRMS_Storage.php` | `4708209E867C882E3989D169D3DF81AE25BB2A60AF25810A20AB3E280860F09E` | User-owned HRMS storage configuration. |
| `app/Services/HRMS/HRMSStorageService.php` | `74BBBAD4A1E7D581792089D6FCF01B26FB3012F44C315B0C6A75DAD4A7EE10BA` | Safe evidence-path creation and containment. |
| `HRMS_Assets/images/EFactor-logo.png` | `815873D66D0473061A30D6397D9EA82331C2A0F5C0E16BEA548360FA686FB258` | Case-exact asset requested by the corrected shell. |

## Files intentionally excluded

- `app/Config/HRMS_Routes.php`: the screenshots prove the affected live routes already resolve; the uploaded copy is stale compared with the current workspace and deploying it could overwrite unrelated route work.
- All SQL and all `Databases/*.sql`: no database change is proven or included.
- `V1/HRMS/` and `app/Controllers/API/V1/HRMS/`: inactive duplicate controller locations.
- `app/Views/Hrms/pages/daily-attendance.php`: inactive legacy view.
- Tracking, Payroll, Recruitment, Exit, Appraisals, Finance, Assets, and shared authentication files.

## Safe deployment sequence

1. Back up the 13 exact destination files listed above.
2. Extract `HRMS_CODEX_LIVE_FIX_DEPLOY_20260903.zip` into the CodeIgniter project root, preserving paths. Do not create an extra wrapper folder.
3. Verify server-side SHA-256 values against this table.
4. Invalidate OPcache/reload the PHP service through the hosting control panel, then hard-refresh the browser.
5. Verify the exact Employee Directory page/data requests, visible Daily Attendance rows, and one authorized employee GPS/photo check-in.
6. If a request still fails, collect its response body plus the matching CodeIgniter/PHP log entry before changing schemas or permissions.

No file or folder deletion is required by this package.
