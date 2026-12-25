# HRMS Local Fix — Changed Files

Date: 2026-09-08

## Product source modified

| Path | Before SHA-256 | After SHA-256 | Reason |
|---|---|---|---|
| `app/Views/Hrms/index.php` | `CC106B0926507312F6DEF1FBCBE866B6C94C41E4BFC2E9E2ADE07A97BC64C4CA` | `5AC696531CF641DA148223B670C31533CDE76587DCB284B18AB649CC6DB51D96` | Correct the case-sensitive footer logo URL in the active shell. |
| `app/Views/Hrms/pages/employees/details.php` | `031D8DE8F9126BFDC1311823F8EADF97211A2C6C4E66446DC0F2821316A8190A` | `35AC8EA25BCACF1A2039E243C7975A697F687209AFABFE2028864265C24A2B8F` | Apply CodeIgniter CSRF tokens/headers to My Profile writes and GPS/photo Self Check-In. |

No controller, model, service, route, shared-authentication, database, or SQL file was modified for the reported failures.

## Test/support files modified or added

| Path | Change | Before SHA-256 | After SHA-256 | Reason |
|---|---|---|---|---|
| `tests/hrms/hrms_server_deploy_audit_20260903.php` | Modified | `ED301C48B4AB93CD840D6CEB3968DB3E651426E7634ACDB176D62DC882783B07` | `4875DC7B1FA88D5A004609825C74AF2CEBB1C853136549B5F5596B7CAB0DAC65` | Audit the actual active shell rather than its removed duplicate. |
| `tests/hrms/check_employee_details_inline_js.js` | Added | Missing | `CA4711CDD0ED8D07021E366B25216A4DDFA1921B4E14685983A17AAEEEC3E31A` | Repeatable syntax check for the modified My Profile JavaScript. |
| `tests/hrms/check_hrms_php74_compat.php` | Added | Missing | `BFABB1FDD4B86DD3DE29A0783D34F2DAA50E3F8CB4E4AC91203FBCE1909111F6` | Scan the complete active HRMS runtime for PHP 8-only syntax and core functions. |
| `tests/hrms/payroll_overview_runtime_proof.php` | Modified | Not captured | `9A838A7B5386B542F4CE3213EA796DBD547B5CC0096C90D3B30ADB26CCD9E484` | Verify the nested runtime view and expected absence of the dead flat stub. |
| `tests/hr_cases/setup_hr_cases_manual_uat.php` | Modified | `722B1ADC63FF6F358242A4C8D284DDDDD0D5FAEC373BA66876BDB07A484EB39A` | `5C41449201260EE3C19794A73ABBD9C01888256B4B4630FEC90C7F96D3F67167` | Point generated UAT evidence to the active HRMS shell path. |
| `tests/hr_cases/setup_hr_cases_final_uat.php` | Modified | `8FD48E03DEE283731769F0DCE4966C36AECFFBAF0B3534D16ED7387AAF82AE59` | `C43D004D9C91E39D7558F93144AB808E2AB2C44B2AA0CA6E9F0F41A2BE57F9E3` | Point generated UAT evidence to the active HRMS shell path. |

## Generated artifacts

| Path | SHA-256 | Purpose |
|---|---|---|
| `docs/hrms/HRMS_DEAD_FILE_QUARANTINE_MANIFEST_20260908.csv` | `F05C3E1FAE358E8E13B8CBFE5CAE3EE53E245C4C86FDCC0FB433D32F77991A5F` | Exact 106-file deletion inventory with original hashes. |
| `docs/hrms/HRMS_CLEAN_RUNTIME_DEPLOY_MANIFEST_20260908.csv` | `4BA2535B7416AD2842A1AC4D347AC3F887A345025E19D4E7939B24329160CA6A` | Exact 277-file deployment inventory and hashes. |
| `writable/backup/HRMS_DEAD_FILES_QUARANTINE_20260908.zip` | `68D5AA14201F25407DB5D135C5ABB4A85488E0E2133B66618B1C85BA2FB884C2` | Recoverable copy of all removed files. |
| `HRMS_CLEAN_RUNTIME_DEPLOY_20260908.zip` | `D6DC0E82DA31A19721816A4FCB7A0A4DC8DEB0084F41FF9115A31F7FE0A8DC3E` | Clean, path-correct HRMS runtime deployment overlay. |
| `docs/hrms/HRMS_LOCAL_FIX_AND_CLEANUP_REPORT_20260908.md` | Self | Main investigation, cleanup, tests, and deployment report. |
| `docs/hrms/HRMS_LOCAL_FIX_CHANGED_FILES_20260908.md` | Self | This change inventory. |

## Superseded deployment artifacts relocated

| From project root | New location | SHA-256 | Reason |
|---|---|---|---|
| `HRMS_CODEX_LIVE_FIX_DEPLOY_20260903.zip` | `writable/backup/HRMS_CODEX_LIVE_FIX_DEPLOY_20260903.zip` | `D0E4446D280E1A0927E55FD06C16C1149698A4ED0E6D6DC016F9E27D2FA19B01` | Superseded package referenced an inactive shell view. |
| `HRMS_LIVE_STABILIZATION_DEPLOY_20260901.zip` | `writable/backup/HRMS_LIVE_STABILIZATION_DEPLOY_20260901.zip` | `7408EA332290330C047C5E38088BB9CBA6855D84AB8DFC1C640B5F98DE0DA733` | Superseded by the fully verified clean runtime overlay. |

## Deleted files

Exactly 106 files were deleted. The authoritative exact path list, sizes, reasons, and pre-delete SHA-256 values are in `docs/hrms/HRMS_DEAD_FILE_QUARANTINE_MANIFEST_20260908.csv`.

Summary:

- 41 files from inactive `V1/HRMS/`.
- 54 files from inactive root `Views/Hrms/`.
- 8 superseded/invalid views below the active tree.
- 2 unreferenced HRMS assets.
- 1 unrouted controller replaced by active routed controllers.

Database changes: none.
