-- Repair Inwards ledger rows whose voucher already stores a canonical Factor
-- branch id (BH...) while the ledger or its matching balance stored a blank
-- branch. This is the PHP 7.4 result of comparing a BH... id with 0.
--
-- Scope is deterministic:
--   * stock-in vouchers referenced as inventory_inward
--   * voucher branch matches ^BH...
--   * ledger branch is NULL or blank
-- Numeric legacy branch ids and vouchers with a blank branch are not changed.
-- Quantities are not changed. A blank balance is updated only when no active
-- balance already uses the voucher branch for the same stock identity.
-- Safe to run more than once.

START TRANSACTION;

UPDATE inventory_stock_ledger l
INNER JOIN inventory_stock_vouchers v
        ON v.id = l.voucher_id
       AND v.brand_id = l.brand_id
       AND v.voucher_type = 'stock_in'
       AND v.status = 'posted'
       AND v.reference_type = 'inventory_inward'
       AND v.branch_id REGEXP '^BH[A-Za-z0-9_-]{3,59}$'
SET l.branch_id = v.branch_id
WHERE l.branch_id IS NULL OR TRIM(l.branch_id) = '';

UPDATE inventory_stock_balances b
INNER JOIN inventory_stock_ledger l
        ON l.brand_id = b.brand_id
       AND l.warehouse_id = b.warehouse_id
       AND l.item_id = b.item_id
       AND COALESCE(l.location_id, 0) = COALESCE(b.location_id, 0)
       AND COALESCE(l.batch_id, 0) = COALESCE(b.batch_id, 0)
       AND COALESCE(l.serial_id, 0) = COALESCE(b.serial_id, 0)
INNER JOIN inventory_stock_vouchers v
        ON v.id = l.voucher_id
       AND v.brand_id = l.brand_id
       AND v.voucher_type = 'stock_in'
       AND v.status = 'posted'
       AND v.reference_type = 'inventory_inward'
       AND v.branch_id REGEXP '^BH[A-Za-z0-9_-]{3,59}$'
       AND l.branch_id = v.branch_id
SET b.branch_id = v.branch_id,
    b.updated_at = NOW()
WHERE (b.branch_id IS NULL OR TRIM(b.branch_id) = '')
  AND b.status = 'active'
  AND NOT EXISTS (
      SELECT 1
      FROM (
          SELECT id, brand_id, branch_id, warehouse_id, item_id, location_id, batch_id, serial_id
          FROM inventory_stock_balances
          WHERE status = 'active'
      ) existing
      WHERE existing.brand_id = b.brand_id
        AND existing.branch_id = v.branch_id
        AND existing.warehouse_id = b.warehouse_id
        AND existing.item_id = b.item_id
        AND COALESCE(existing.location_id, 0) = COALESCE(b.location_id, 0)
        AND COALESCE(existing.batch_id, 0) = COALESCE(b.batch_id, 0)
        AND COALESCE(existing.serial_id, 0) = COALESCE(b.serial_id, 0)
        AND existing.id <> b.id
  );

COMMIT;

-- Verification: inward ledger rows that are still blank after the repair.
-- The expected result is zero rows. Opening-stock rows whose voucher branch
-- is also blank stay untouched and are not part of this result.
SELECT l.id, l.voucher_id, v.voucher_no, v.reference_id, v.branch_id AS voucher_branch, l.branch_id AS ledger_branch
FROM inventory_stock_ledger l
INNER JOIN inventory_stock_vouchers v
        ON v.id = l.voucher_id
       AND v.brand_id = l.brand_id
       AND v.reference_type = 'inventory_inward'
WHERE l.branch_id IS NULL OR TRIM(l.branch_id) = '';
