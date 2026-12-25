# Exit Management v2 Rollback Plan

## Preconditions

1. Stop new Exit case mutations and record the exact rollback window.
2. Export current Exit v2 tables and ERP HRMS module-grant evidence before changing anything.
3. Identify any real cases completed after deployment. Do not blanket-reactivate HRMS access or restore assignments.
4. Confirm the backup checksum:
   `0E5C346D50121DCF9620B1C37D24185B95EC73B147746CCE9C379FE57F9D14C2`.

## Code rollback

- Restore only the files listed in `CHANGED_FILES_MANIFEST.md` from the pre-slice source or deployment artifact.
- Remove new Exit-only service/test/report files only after code traffic has been stopped and references have been checked.
- Retain compatibility redirects until clients no longer use legacy Exit URLs.
- Do not roll back unrelated shared-file edits from other concurrent work; shared controller, route, and shell files must be merged at the documented Exit-specific sections.

## Database rollback

1. Run `database/exit_management_v2/01-precheck.sql` and archive its output.
2. Review `database/exit_management_v2/04-rollback.sql` against the current row counts.
3. Back up all v2-owned rows created after deployment.
4. Execute the guarded rollback only in the intended schema and maintenance window.
5. Restore legacy structures/data from `writable/backup/exit-management-v2/hrms-exit-before-v2-20260801-144500.sql` only if the data owner approves overwriting post-migration Exit changes.
6. Verify employee records, assignments, case history, and checklist history before reopening traffic.

MySQL DDL may auto-commit. Do not assume a surrounding transaction can atomically reverse every DDL statement.

## Operational compensation

Database rollback does not safely reverse real offboarding actions. For each completed case:

- Verify the global ERP identity remained active.
- Review the case's `hrms_exit_access_actions` evidence and the actual `erp_user_module_access` row.
- Reactivate HRMS access only through an approved brand-scoped entitlement action.
- Restore an Employee Master assignment/seat only through the organization authority with effective dates and occupancy checks.
- Coordinate any downstream Finance, Assets, Attendance/Leave, DMS, or Recruitment actions with their owning modules.
- Add a compensating audit event; never delete the original closure/access history.

## Verification after rollback

- Existing Exit pages/routes behave as expected for the restored version.
- No global ERP identity was disabled or recreated.
- Unrelated ERP module grants are unchanged.
- Brand-scoped counts and cross-brand invariants match the approved rollback snapshot.
- Historical Exit and assignment records remain queryable by authorized administrators.

