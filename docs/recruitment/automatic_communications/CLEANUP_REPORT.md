# Recruitment Cleanup Report

## Backup-table audit

`database/recruitment_cleanup/BACKUP_TABLE_AUDIT.csv` records 43 suspicious tables across `hrms_db` and `factor_db2`, including row counts, active-table relationship, code/dependency evidence, uniqueness, recommendation, and approval.

Actions:

- 29 HRMS Employee Master snapshot tables: `EXPORT THEN DROP`; exact structure/data exported and verified, then guarded drop executed.
- 5 Attendance backup tables: `KEEP`; outside Recruitment ownership and/or contain unique attendance/device evidence.
- 6 Employee Master v1 backups: `KEEP`; referenced by `erp_db.sp_apply_employee_master_legacy_cleanup_v1`.
- 3 Factor tables: `MANUAL REVIEW`; outside Recruitment ownership and not conclusively disposable.

Export location: `writable/backups/hrms-database-table-cleanup-20260731-160050`

- Combined SQL SHA-256: `550046C6B0703B47F4D5A24136D7B6EFE590959DE2364258CF37048585624F39`
- Manifest SHA-256: `379385CFD94DE9FE445A8DE7E2E07BDD908381B5937B63D24083F56357B3AB88`
- Each per-table export was readable and contained its matching `CREATE TABLE`.
- Guarded SQL enforced exact row counts and database dependency checks before drop.
- Post-drop verification: 0 removed targets remain, all 11 active workforce tables remain, and all 11 intentionally retained HRMS backups remain.

The initial precheck correctly failed closed when its information-schema query and self-referencing destructive guard were too broad. Both scripts were corrected and rerun before any table was dropped.

## Confirmed Recruitment residue cleanup

The first failed communication E2E run was identified by its exact run key, exported from 36 participating table scopes, then deleted in referential reverse order. A second audit proved one older orphan E2E interview and 17 deleted-parent E2E hiring-request timeline rows; those exact rows were separately exported and removed.

Backups:

- `writable/backups/hrms-recruitment-test-cleanup-20260731-163832` — manifest SHA-256 `BD2D2320D85188E2EBA35B3737F4AD5A77911677A9AED03534DB84276253A93F`
- `writable/backups/hrms-recruitment-orphan-cleanup-20260731-164430` — manifest SHA-256 `D8C2E33F7DB63F652F59DDB30C71533526AFEE119E8DB84514B6328EF0BACB04`

Executed guarded scripts:

- `06_CLEAN_CONFIRMED_RECRUITMENT_E2E_RUN.sql`
- `07_VERIFY_TEST_RECORD_CLEANUP.sql`
- `08_CLEAN_CONFIRMED_ORPHAN_E2E_ROWS.sql`
- `09_VERIFY_CONFIRMED_ORPHAN_REMOVAL.sql`

All exact verification counts are zero. The E2E harness cleanup was also extended to cover the correct outbox columns, hiring-request timeline rows, and residual searches for both timeline and communications.

## Latest residue inventory

`tests/recruitment/automatic_communications/audit_recruitment_residue.php` regenerated `TEST_RECORD_AUDIT.csv` after cleanup:

- exact run-key matches in active databases: 0
- broad demo-indicator matches: 63, retained for manual review
- unproven historical timeline orphans: 85, retained for manual review
- exported removed rows represented in backup SQL: 212
- CSV records: 360

Broad tokens such as `TM Demo`, `talentdemo.test`, `talent-demo`, `demo.local`, `PROBE`, and `FoundVal` were never used alone as deletion authority. Historical activity/timeline rows were retained unless a specific E2E run and missing parent jointly proved disposal.

Generated `writable/recruitment-to-employee-e2e/RECRUIT-E2E-*/results.json` files were retained as test evidence. Exact run-key file-storage searches found no orphan generated product PDF requiring deletion. Disposable browser identity records and permission overrides were removed; the HRMS/ERP/Factor verification is zero.

## Restore and retention

`05_RESTORE_BACKUP_TABLES.sql` describes the explicit table restore command and refuses restore when target tables already exist. The two Recruitment cleanup backup directories contain exact row exports for deleted test records. Retain all four referenced backup directories until release acceptance and operational backup confirmation.

No destructive schema cleanup was performed outside conclusively disposable, fully exported HRMS backup tables. The communication outbox schema is additive; its separate rollback is provided but was not executed.
