-- Review only. Do not run DELETE or UPDATE from this file.
-- The old Codes & Labels totals counted every barcode/QR row, including
-- batch, serial, warehouse and location identifiers. The registry now
-- counts finished goods and item-level codes only. These queries show
-- the rows that used to inflate the totals. They are not deleted.

-- Identifier rows that are not item-level barcode or QR assignments.
SELECT identifier_kind, entity_type, status, verification_state, COUNT(*) AS row_count
FROM inventory_identifiers
GROUP BY identifier_kind, entity_type, status, verification_state
ORDER BY row_count DESC;

-- Active item-level codes that the new registry treats as assigned.
SELECT COUNT(*) AS active_item_codes
FROM inventory_identifiers
WHERE entity_type = 'item'
  AND identifier_kind IN ('barcode', 'qr')
  AND status = 'active';
