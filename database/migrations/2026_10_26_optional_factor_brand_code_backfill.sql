-- OPTIONAL. Not applied.
-- Fills only empty factor_db2.brands.brand_id values.
-- Does not change brands.id and does not replace an existing code.
-- Format: BR-000203 for company 203.
-- Run only as an explicit local backfill.

UPDATE factor_db2.brands AS target
LEFT JOIN factor_db2.brands AS existing
    ON existing.brand_id = CONCAT('BR-', LPAD(target.id, 6, '0'))
   AND existing.id <> target.id
SET target.brand_id = CONCAT('BR-', LPAD(target.id, 6, '0'))
WHERE (target.brand_id IS NULL OR target.brand_id = '')
  AND existing.id IS NULL;
