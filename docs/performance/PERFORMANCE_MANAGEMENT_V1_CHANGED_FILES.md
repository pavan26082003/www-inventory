# Performance Management V1 — Exact Changed Files

The workspace is not a Git repository, so reliable before hashes are unavailable. Current SHA-256 values are recorded below. `Created` means added by this implementation; `Modified` means an existing Performance foundation/UI file was extended. No legacy Appraisals file is in this list.

| Change | File | Reason | Current SHA-256 |
|---|---|---|---|
| Modified | `app/Controllers/HRMS/Performance/PerformanceController.php` | Convert mock controller to live API-backed workspace | `360CCABC9743DF2D6841AE5297606CE4245B7030D1BC47C3643BD3DA072E6876` |
| Modified | `app/Models/HRMS/Performance/PerformanceModel.php` | Complete periods/objectives/reviews/outcomes/check-ins/development/settings persistence | `479D7439BB6740E8B071A13EAEF02CC1F647AF545129BD6638D0D6952BD371D8` |
| Modified | `app/Services/HRMS/Performance/PerformanceAchievementService.php` | Safe missing-weight handling in centralized calculation | `DEFECDAC1C3200C3CEB18EBC9B8EF5B7A57E546A498A9AE3DB057567FEEA9B39` |
| Modified | `app/Services/HRMS/Performance/PerformancePermissionService.php` | Role aliases and scoped management capabilities | `1A53FB1BAF5CBD40719212640784A70CB4CF4B01D3D1BAB539C74F809CA95715` |
| Modified | `app/Services/HRMS/Performance/PerformanceService.php` | Profiles/team summaries and atomic snapshot workflow | `B8408DA584C063386BB238E8FEC3DCA4C903A37DEBC41434CD42A57E60DAC224` |
| Modified | `API/V1/HRMS/Performance/PerformanceApiController.php` | Live role-aware APIs and action endpoints | `D1226F49C51786479C83E99EF8D65E1B5D0C574D5EA951F360329345243CD3EB` |
| Modified | `app/Views/Hrms/pages/performance/index.php` | Replace mock UI with connected seven-page responsive workspace | `5FC7D873121F7831C0762137772F8B2B9EA8B38579D33C6D8BAA75D5346E417D` |
| Modified | `app/Config/HRMS_Routes.php` | Register Performance-only page/API routes and aliases | `4F978F8FE4F0E5AE42D7AB403022BC807A80CF2FA910CC3EAA1E868CAD4F2326` |
| Created | `database/performance_v1/01-precheck.sql` | Read-only dependency/schema precheck | `1F461E0D1BDE8259236AEEF7E1D1ECE8CFE0D9E38934E040E952A73938963AD5` |
| Created | `database/performance_v1/02-apply.sql` | Additive, idempotent install/upgrade | `17D3A59633604419C540C0067040121C94C6A2E3DCA40AD459767DB494B23244` |
| Created | `database/performance_v1/03-verify.sql` | Post-apply table/column verification | `7CD3D6ECB05487FBDD1A61FAAAC6A4BD2304C2799A251C7442647A9B574E5D45` |
| Created | `database/performance_v1/04-rollback.sql` | Safe review-only rollback guidance | `B330E7B5665FF12DD533EF08D6A04ECB9FFCAF19E7ED6DA706DB8DD27DC48FBB` |
| Created | `database/performance_v1/05-demo-seed.sql` | Explicit opt-in, same-brand guarded sample data | `BC5533928EED9B9F36D1281CC51717B1BC1C4CE5FEB5F9EE3ADBDFD6A6B990E7` |
| Modified | `tests/hrms/performance_ui_foundation_static_verify.php` | Update prototype assertions to live-workspace assertions | `03123312621B5DB5CCE4B50237D0038090BDED4C4AEDDE1C8D616367EB78CFD9` |
| Created | `tests/hrms/performance_v1_acceptance.php` | Disposable end-to-end workflow/security/snapshot harness | `BDFCB4A44219FE00423B010E5353F99DD88A9D516A24E778BDCABB6FF1EB580A` |
| Created | `docs/performance/PERFORMANCE_MANAGEMENT_V1_IMPLEMENTATION_REPORT.md` | Implementation, database, route and test report | Self-referential report artifact; hash omitted |
| Created | `docs/performance/PERFORMANCE_MANAGEMENT_V1_CHANGED_FILES.md` | Exact changed-files inventory | Self-referential report artifact; hash omitted |

Reused without modification in this implementation:

- `API/V1/HRMS/Performance/PerformanceBaseApiController.php`
- existing HRMS session/context and Employee Master reporting hierarchy files
- existing HRMS shell/sidebar and global theme assets
