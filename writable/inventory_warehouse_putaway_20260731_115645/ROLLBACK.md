# Rollback

Rollback is deliberately conservative because confirmed putaway can create official stock vouchers, ledger rows and balances.

## Application rollback

1. Stop new inbound receiving and putaway confirmations.
2. Restore the eight changed files from the matching application backup.
3. Remove only the twelve new files listed in FILES_CHANGED.md.
4. Clear route/view caches if enabled.

## Database rollback

1. Take a fresh backup even if an earlier backup exists.
2. Run database/inventory_warehouse_putaway_v1/04-rollback.sql and inspect operational_rows_requiring_export_or_reversal.
3. If the count is non-zero, do not delete putaway data or stock rows. Reverse posted stock through the official Inventory stock service and retain audit references.
4. Only when the operational count is zero may an administrator deliberately execute the commented DROP/ALTER statements in 04-rollback.sql.

The rollback SQL is non-destructive by default. It reports operational usage and leaves destructive statements commented.

## Exact schema restoration

The additive rollback does not attempt to guess how newly configured location types should map back to the old enum. Exact restoration requires restoring inventory_warehouse_putaway_before.sql and the matching application backup. Restoring that dump replaces the complete Inventory database and must therefore be treated as a full-environment recovery, not a routine migration rollback.

## Existing stock

Never delete voucher, ledger or balance rows to undo a confirmed allocation. Never relocate existing stock with direct SQL.
