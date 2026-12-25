# Attendance Final QA Changed Files

Date: 2026-09-29

## Runtime files

1. `app/Models/HRMS/HRMSAttendanceWorkbenchModel.php`
   - Correct leave-ledger enum/date contract.
   - Transactional row locks and duplicate guards for leave and OT decisions.
   - Workbench policy/queue corrections.
2. `app/Models/HRMS/HRMSAttendanceModel.php`
   - Valid Workbench Daily source.
   - Transactional correction approve/reject protection.
   - Finalize/reopen audit records.
3. `app/Models/HRMS/HRMSRequestModel.php`
   - Attendance manager review-authority bridge.
   - Allowed source-status guard for decisions.
4. `app/Views/Hrms/pages/attendance/workbench.php`
   - Returned-for-information state is visible but not actionable.
   - Correct counters, disabled waiting action, inline toast and submission guard.

## Database

5. `database/migrations/2026_09_29_hrms_attendance_final_hardening.sql`
   - Additive/idempotent leave-reference unique key and deployment contract checks.

## Automated QA

6. `tests/hrms/attendance_final_qa_static_verify.php`
7. `tests/hrms/attendance_final_qa_runtime_verify.php`
8. `tests/hrms/attendance_final_http_verify.php`
9. `tests/hrms/hrms_daily_attendance_render_test.php`
   - Updated stale sync expectations to the current explicit force-sync architecture.

## Reports

10. `docs/attendance/ATTENDANCE_END_TO_END_QA_REPORT.md`
11. `docs/attendance/ATTENDANCE_DB_CONTRACT_AUDIT.md`
12. `docs/attendance/ATTENDANCE_CHANGED_FILES.md`

