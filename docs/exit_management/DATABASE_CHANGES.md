# Exit Management v2 Database Changes

## Execution status

The reviewed migration was applied to local `hrms_db` and then rerun to prove idempotency. MySQL verification on 2026-08-01 used MySQL 8.0.46 and passed all required-table, required-column, case-number, duplicate-number, legacy-task-migration, cross-brand-task, and permission-key checks.

Pre-migration backup:

- Path: `writable/backup/exit-management-v2/hrms-exit-before-v2-20260801-144500.sql`
- SHA-256: `0E5C346D50121DCF9620B1C37D24185B95EC73B147746CCE9C379FE57F9D14C2`
- Size: 18,569 bytes

## Reviewed SQL

- `database/exit_management_v2/01-precheck.sql` — environment, table presence, counts, cross-brand links, orphan checks, and source-row review.
- `database/exit_management_v2/02-apply.sql` — guarded/idempotent schema creation, controlled column additions, indexes, permissions, legacy case-stage normalization, and checklist-to-task migration.
- `database/exit_management_v2/03-verify.sql` — required structures and invariants.
- `database/exit_management_v2/04-rollback.sql` — guarded removal of v2-owned structures. It intentionally does not destroy preserved legacy history.

## Structures added or reconciled

The apply script creates or ensures these normalized Exit-owned tables:

- `hrms_exit_case_participants`
- `hrms_exit_case_approvals`
- `hrms_exit_workstreams`
- `hrms_exit_tasks`
- `hrms_exit_task_dependencies`
- `hrms_exit_task_evidence`
- `hrms_exit_task_waivers`
- `hrms_exit_knowledge_transfer_plans`
- `hrms_exit_knowledge_transfer_items`
- `hrms_exit_interviews`
- `hrms_exit_integration_links`
- `hrms_exit_access_actions`
- `hrms_exit_documents`
- `hrms_exit_acknowledgements`
- `hrms_exit_replacement_links`
- `hrms_exit_notification_deliveries`

It also creates `hrms_exit_migration_audit`, extends the dedicated case-event ledger, adds controlled case metadata and optimistic-version fields to `hrms_exit_records`, and expands the existing Employee Master status set only with reviewed separation outcomes.

## Data migration behavior

- Existing Exit IDs and employee references are preserved.
- Legacy checklist rows are represented in normalized tasks without deleting the original rows.
- Legacy statuses are mapped to controlled `current_stage` values; source statuses remain visible for compatibility.
- Brand-scoped case numbers are populated and verified unique.
- Ambiguous historical records are retained rather than silently corrected.
- The current precheck reports 7 Exit records, 25 legacy checklist rows, zero orphan checklist rows, and one pre-existing cross-brand employee-link exception. The exception was not changed.

## Cross-database access data

No new identity schema was created. Runtime access cutoff uses the authoritative `erp_db.erp_user_module_access` record for the resolved ERP user, brand, and `module_key = 'hrms'`. The global `erp_db.erp_users` identity is not disabled. The test harness created and removed only prefixed disposable ERP rows.

## Rollback caution

DDL atomicity varies in MySQL. Review `04-rollback.sql` and the backup before production rollback. ERP module entitlement mutations created by completed real exits are operational business actions and must be compensated through an approved case-specific process, not by a blanket SQL rollback.

