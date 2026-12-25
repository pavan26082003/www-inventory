# Inventory Inbound Expected Lines and Putaway Corrections v1

Run these files against inventory_db in order:

1. 01-precheck.sql
2. 02-apply.sql
3. 03-verify.sql

04-optional-main-wh-receiving-areas.sql is business-data commissioning and is not part of the automatic schema install.

02-apply.sql is the corrected import version. It does not use DELIMITER or temporary stored procedures, so it works with importers that reject client-side delimiter directives. It is safe to retry and only backfills a legacy receiving row when exactly one expected line matches.

Take a fresh database backup before applying the migration. Use 05-rollback.sql only as guarded rollback guidance.
