# Inventory Clean-Slate Dry-Run — INV-CLEANSLATE-20260730-51414661

## Environment confirmation
- ENVIRONMENT: `development`
- Host: `DESKTOP-RS4BIDG` (local AMPPS)
- brand_id: `1`
- Databases: `inventory_db`, `erp_db`
- Production: **No**
- Backup dir: `C:\Program Files\Ampps\backups\inventory_clean_slate_INV-CLEANSLATE-20260730-51414661`

## Summary counts (brand_id=1)
- **item_masters**: 71
- **categories**: 26
- **templates**: 3
- **attributes**: 13
- **families**: 8
- **boms**: 3
- **stock_balance_rows**: 27
- **on_hand_qty**: 5650
- **reserved_qty**: 22
- **reservations**: 9
- **supply_plans**: 7
- **inbounds**: 49
- **outbounds**: 3
- **stock_vouchers**: 98
- **stock_ledger_rows**: 112
- **inventory_scoped_erp_requests**: 147
- **non_inventory_erp_requests_remain**: 8
- **all_brand1_erp_requests**: 131
- **safe_to_delete_erp_request_ids**: 12
- **blocked_erp_request_ids**: 135
- **warehouses_preserved**: 6
- **locations_preserved**: 25
- **units_preserved**: 9
- **settings_preserved**: 6

## Planned table actions
| Database | Table | Brand 1 rows | Planned action | Preserved? |
|----------|-------|--------------|----------------|------------|
| inventory_db | `inventory_adjustment_items` | 1 | DELETE brand_id=1 | No |
| inventory_db | `inventory_adjustments` | 1 | DELETE brand_id=1 | No |
| inventory_db | `inventory_audit_logs` | 195 | DELETE brand_id=1 | No |
| inventory_db | `inventory_barcode_tags` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_batches` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_bom_version_lines` | 15 | DELETE brand_id=1 | No |
| inventory_db | `inventory_bom_versions` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_boms` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_categories` | 26 | DELETE brand_id=1 | No |
| inventory_db | `inventory_delivery_proofs` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_family_attribute_values` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_gate_passes` | 11 | DELETE brand_id=1 | No |
| inventory_db | `inventory_inbound_deliveries` | 49 | DELETE brand_id=1 | No |
| inventory_db | `inventory_inbound_receiving_lines` | 69 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_attribute_options` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_attribute_values` | 161 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_attributes` | 13 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_import_jobs` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_import_maps` | 1 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_template_attributes` | 10 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_template_categories` | 9 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_templates` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_item_uoms` | 72 | DELETE brand_id=1 | No |
| inventory_db | `inventory_items` | 71 | DELETE brand_id=1 | No |
| inventory_db | `inventory_opening_stock` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_opening_stock_items` | 12 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_dispatch_lines` | 2 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_dispatches` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_events` | 6 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_exceptions` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_package_items` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_packages` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_reservation_allocations` | 2 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_return_lines` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_outbound_returns` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_physical_count_items` | 2 | DELETE brand_id=1 | No |
| inventory_db | `inventory_physical_counts` | 1 | DELETE brand_id=1 | No |
| inventory_db | `inventory_product_families` | 8 | DELETE brand_id=1 | No |
| inventory_db | `inventory_purchase_suggestions` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_reorder_rules` | 4 | DELETE brand_id=1 | No |
| inventory_db | `inventory_request_supply_components` | 0 | DELETE brand_id=1 | No |
| inventory_db | `inventory_request_supply_plan_lines` | 13 | DELETE brand_id=1 | No |
| inventory_db | `inventory_request_supply_plans` | 7 | DELETE brand_id=1 | No |
| inventory_db | `inventory_reservation_items` | 4 | DELETE brand_id=1 | No |
| inventory_db | `inventory_reservations` | 9 | DELETE brand_id=1 | No |
| inventory_db | `inventory_rfid_tags` | 1 | DELETE brand_id=1 | No |
| inventory_db | `inventory_serial_numbers` | 3 | DELETE brand_id=1 | No |
| inventory_db | `inventory_settings` | 6 | PRESERVE | Yes |
| inventory_db | `inventory_stock_balances` | 27 | DELETE brand_id=1 | No |
| inventory_db | `inventory_stock_ledger` | 112 | DELETE brand_id=1 | No |
| inventory_db | `inventory_stock_voucher_items` | 105 | DELETE brand_id=1 | No |
| inventory_db | `inventory_stock_vouchers` | 98 | DELETE brand_id=1 | No |
| inventory_db | `inventory_transfer_items` | 2 | DELETE brand_id=1 | No |
| inventory_db | `inventory_transfers` | 1 | DELETE brand_id=1 | No |
| inventory_db | `inventory_units` | 9 | PRESERVE | Yes |
| inventory_db | `inventory_warehouse_locations` | 25 | PRESERVE | Yes |
| inventory_db | `inventory_warehouses` | 6 | PRESERVE | Yes |
| erp_db | erp_requests (inventory-scoped SAFE) | 12 | DELETE by ID | No |
| erp_db | erp_requests (inventory-scoped BLOCKED) | 135 | PRESERVE (procurement refs) | Yes* |
| erp_db | erp_requests (non-inventory) | 8 | PRESERVE | Yes |

## Cross-module reference findings
- Blocked inventory request IDs: **135** (referenced by procurement_db).
- Safe to delete inventory request IDs: **12**.
- Procurement-owned rows will **not** be deleted or nullified.

## Authorization gate
- development environment confirmed: YES
- backup created successfully: YES
- Inventory request ownership verified: YES
- non-Inventory request count preserved: 8
- cross-module references reviewed: YES (135 blocked)
- delete manifest complete: YES

