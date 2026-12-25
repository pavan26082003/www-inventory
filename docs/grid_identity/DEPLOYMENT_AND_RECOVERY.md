# Deployment and recovery

Production was not changed by this work. The Factor database is not part of the migration.

## What the SQL does

Use the four separate files in `GRID_ID_SEPARATE_SQL`, not a consolidated migration:

- `01_HRMS_GRID_ID_UPDATE.sql` for `hrms_db`, including both `hrms_message*` and `msg_*`
- `02_INVENTORY_GRID_ID_UPDATE.sql` for `inventory_db`
- `03_TRACKING_GRID_ID_UPDATE.sql` for `tracking_db`
- `04_ATTENDANCE_GRID_ID_CHECK.sql` for a read-only `attendance_db` check

They use ordinary `ALTER TABLE` and `SELECT` statements. They do not prepare statements, and they do not read or modify Factor. Attendance is not altered. The static alters match the uploaded dumps, which have no GRID columns, and are not automatically rerunnable. Run the read-only Part 1 first. If a column already exists, execute only the reviewed missing-column statements.

## Order

1. Back up the module schemas with the normal backup tool.
2. Select `hrms_db` and import `01_HRMS_GRID_ID_UPDATE.sql` only when Part 1 shows every required GRID column is still missing and compatible. Otherwise run the reviewed statements from Part 1.
3. Repeat for `inventory_db` and `tracking_db`. The attendance file is optional and read-only.
4. Upload the PHP files over the same paths. Do not upload `writable`, database dumps, test scripts, or credential files.
5. Open an authenticated HRMS or Inventory home page. The existing sync reads Factor through its HTTP identity API and fills null module companions. It does not write to Factor. Tracking, Messages, and Factor home pages use the same bounded batch. GPS, heartbeats, attendance punches, and public routes do not.
6. A maintenance retry remains `POST /index.php/api/v1/factor/identity` with `action=grid-sync-retry` and the existing service API key. GET does not change sync state.

No server CLI is required. No GRID ID is generated or assigned.

## Recovery

Set a wrong module companion back to NULL on the specific rows, and keep `updated_at = updated_at` where that column exists. Do not drop the companion columns, do not change `users.grid_id`, and do not restore an old database over Factor. Numeric Factor ids continue to authorize access while a companion is null.

## Local confirmation

The four files were executed on isolated copies of the uploaded dumps. See `GRID_ID_MIGRATION_REPORT.md` beside those files. Factor was not modified. MySQL 5.7.44 was not available; the test server was MySQL 8.0.46.
