# Attendance / Leave / OT / Payroll FINAL Hardening — Changed Files

Generated: 2026-09-30

## Code

1. `app/Models/HRMS/HRMSAttendanceModel.php` — raw OT canonical keys; holiday/week-off punch preserve calendar status; unlock blocked under protected Payroll; half-day leave columns on apply; monthly leave_day_units aggregation; approved OT metrics
2. `app/Models/HRMS/HRMSAttendanceWorkbenchModel.php` — Close as No Payable OT; half-day leaveImpact; apply leave_session/units; leave session labels
3. `app/Models/HRMS/HRMSRequestModel.php` — leave_session validation + payload
4. `app/Models/HRMS/HRMSOrganizationModel.php` — normalizeOvertimePolicyConfig central aliases
5. `app/Models/HRMS/HRMSPayrollModel.php` — PayrollAttendanceMoneyHelper rates
6. `app/Services/HRMS/Payroll/PayrollAttendanceMoneyHelper.php` — shared money contract
7. `app/Services/HRMS/ExitManagementV2/ExitSettlementV2Service.php` — same helper; units through LWD
8. `app/Services/HRMS/ExitManagementV2/ExitPayrollEligibility.php` — protected statuses include `completed`
9. `API/V1/HRMS/HRMSAttendanceApiController.php` — close-no-payable endpoint + endpoints map
10. `app/Config/HRMS_Routes.php` — close-no-payable route
11. `app/Views/Hrms/pages/requests.php` — half-day duration UI; Full-Day OT no-stack helper
12. `app/Views/Hrms/pages/attendance/monthly.php` — Approved Hourly OT KPI; Detected vs Approved OT
13. `app/Views/Hrms/pages/attendance/workbench.php` — Close as No Payable OT; half-day display; Full-Day helper

## SQL

14. `Databases/performance_pms_v2/DEV_Attendance_HalfDay_Leave_Schema.sql` — additive leave_session / leave_day_units; legacy table deprecation note

## Docs

15. `docs/attendance/ATTENDANCE_LEAVE_OT_PAYROLL_HARDENING_IMPLEMENTATION.md`
16. `docs/attendance/ATTENDANCE_LEAVE_OT_PAYROLL_FINAL_QA.md`
17. `docs/attendance/ATTENDANCE_DB_CONTRACT_HARDENING.md`
18. `docs/attendance/ATTENDANCE_HARDENING_CHANGED_FILES.md` (this file)
19. `docs/attendance/ATTENDANCE_HARDENING_REMAINING_LIMITATIONS.md`
