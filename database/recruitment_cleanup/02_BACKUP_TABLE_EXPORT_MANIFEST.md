# Confirmed Backup Table Export Manifest

- Exported: 2026-07-31 16:00:50 Asia/Calcutta
- Database: `hrms_db`
- Tables: 29 exact tables classified `EXPORT THEN DROP`
- Combined restorable export: `writable/backups/hrms-database-table-cleanup-20260731-160050/confirmed-backup-tables.sql`
- Combined export SHA-256: `550046C6B0703B47F4D5A24136D7B6EFE590959DE2364258CF37048585624F39`
- Per-table export directory: `writable/backups/hrms-database-table-cleanup-20260731-160050/tables`
- Export manifest: `writable/backups/hrms-database-table-cleanup-20260731-160050/SHA256_MANIFEST.txt`
- Export manifest SHA-256: `379385CFD94DE9FE445A8DE7E2E07BDD908381B5937B63D24083F56357B3AB88`

Validation performed before approval:

- Each of the 29 individual exports was readable and contained its matching `CREATE TABLE` statement.
- Exact live row counts were captured in `BACKUP_TABLE_AUDIT.csv` and are enforced by `03_DROP_CONFIRMED_BACKUP_TABLES.sql`.
- Application/API/test source searches found no references.
- MySQL foreign-key, view, trigger and routine searches found no dependencies on the 29 targets.
- Attendance-owned backups, Employee Master v1 backups referenced by a stored procedure, and Factor-owned tables are excluded.

Restore is explicit and reviewable through `05_RESTORE_BACKUP_TABLES.sql`. The backup directory must be retained until the Recruitment release is accepted.
