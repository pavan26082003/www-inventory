-- Guarded rollback guidance.
-- Do not run after expected lines, receiving waves, quarantine postings or putaway stock vouchers exist.
-- Restore the pre-install inventory_db backup for a complete rollback.

-- Schema-only rollback is intentionally conservative and should only be used on an unused installation.
SET @has_business_rows := (
    SELECT
      (SELECT COUNT(*) FROM inventory_inbound_delivery_items) +
      (SELECT COUNT(*) FROM inventory_inbound_receipt_events) +
      (SELECT COUNT(*) FROM inventory_inbound_receipt_event_lines) +
      (SELECT COUNT(*) FROM inventory_inbound_receiving_lines) +
      (SELECT COUNT(*) FROM inventory_putaway_tasks) +
      (SELECT COUNT(*) FROM inventory_putaway_allocations)
);

SELECT @has_business_rows AS blocking_business_rows,
       CASE WHEN @has_business_rows = 0
            THEN 'Schema rollback may proceed manually.'
            ELSE 'STOP: restore the database backup or reverse business transactions first.'
       END AS rollback_guidance;

-- When blocking_business_rows = 0, a DBA may:
-- 1. Drop uq_inv_putaway_task_wave and restore uq_inv_putaway_task_inbound.
-- 2. Drop the columns added by this patch.
-- 3. Drop inventory_inbound_receipt_event_lines and inventory_inbound_receipt_events.
-- 4. Drop inventory_inbound_delivery_items.
-- Do not automate destructive rollback on a database containing operational records.
