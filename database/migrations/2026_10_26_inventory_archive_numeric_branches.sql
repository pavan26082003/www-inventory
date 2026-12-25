-- Disposable local inventory_db cleanup. Does not modify factor_db2.
-- Numeric branch strings are archived. They are not translated to Factor branch ids
-- and they are not set to NULL. NULL is not company-wide permission.
-- Fresh Factor-branch warehouses are created by the local verification test.

UPDATE inventory_warehouses
SET status = 'archived', is_default = 0, updated_at = NOW()
WHERE status <> 'archived'
  AND (branch_id IS NULL OR branch_id NOT REGEXP '^[A-Za-z][A-Za-z0-9_-]{3,59}$');

UPDATE inventory_warehouse_locations
SET status = 'archived', updated_at = NOW()
WHERE status <> 'archived'
  AND (branch_id IS NULL OR branch_id NOT REGEXP '^[A-Za-z][A-Za-z0-9_-]{3,59}$');

UPDATE inventory_stock_balances
SET status = 'archived', updated_at = NOW()
WHERE status <> 'archived'
  AND (branch_id IS NULL OR branch_id NOT REGEXP '^[A-Za-z][A-Za-z0-9_-]{3,59}$');
