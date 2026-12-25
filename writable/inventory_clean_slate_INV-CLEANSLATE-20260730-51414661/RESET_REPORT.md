# RESET_REPORT — INV-CLEANSLATE-20260730-51414661

## Result: **PASS_WITH_PRESERVED_BLOCKED_REQUESTS**

### 1. Environment confirmation
- development confirmed; host `DESKTOP-RS4BIDG`; brand_id=1; inventory_db + erp_db; Production=No

### 2. Backup paths
- `C:\Program Files\Ampps\backups\inventory_clean_slate_INV-CLEANSLATE-20260730-51414661\inventory_db_20260730_084527.sql` (412141 bytes)
- `C:\Program Files\Ampps\backups\inventory_clean_slate_INV-CLEANSLATE-20260730-51414661\erp_db_inventory_owned_20260730_084527.sql` (886936 bytes)

### 3. Reset run ID
`INV-CLEANSLATE-20260730-51414661`

### 4. Scope
InventoryRequestsModel rule: source_module=inventory OR target_module=inventory OR (empty modules + legacy whitelist).

### 5. Tables inspected
57 inventory_db tables; FK count=0 (none enforced).

### 6. Pre-reset summary
- item_masters: 71
- categories: 26
- templates: 3
- attributes: 13
- families: 8
- boms: 3
- stock_balance_rows: 27
- on_hand_qty: 5650
- reserved_qty: 22
- reservations: 9
- supply_plans: 7
- inbounds: 49
- outbounds: 3
- stock_vouchers: 98
- stock_ledger_rows: 112
- inventory_scoped_erp_requests: 147
- non_inventory_erp_requests_remain: 8
- all_brand1_erp_requests: 131
- safe_to_delete_erp_request_ids: 12
- blocked_erp_request_ids: 135
- warehouses_preserved: 6
- locations_preserved: 25
- units_preserved: 9
- settings_preserved: 6

### 7. Rows deleted per table
- inventory_db.inventory_delivery_proofs: deleted 0 (before 0 → after 0)
- inventory_db.inventory_outbound_exceptions: deleted 0 (before 0 → after 0)
- inventory_db.inventory_outbound_return_lines: deleted 0 (before 0 → after 0)
- inventory_db.inventory_outbound_returns: deleted 0 (before 0 → after 0)
- inventory_db.inventory_gate_passes: deleted 11 (before 11 → after 0)
- inventory_db.inventory_outbound_package_items: deleted 0 (before 0 → after 0)
- inventory_db.inventory_outbound_packages: deleted 0 (before 0 → after 0)
- inventory_db.inventory_outbound_reservation_allocations: deleted 2 (before 2 → after 0)
- inventory_db.inventory_outbound_events: deleted 6 (before 6 → after 0)
- inventory_db.inventory_outbound_dispatch_lines: deleted 2 (before 2 → after 0)
- inventory_db.inventory_outbound_dispatches: deleted 3 (before 3 → after 0)
- inventory_db.inventory_inbound_receiving_lines: deleted 69 (before 69 → after 0)
- inventory_db.inventory_inbound_deliveries: deleted 49 (before 49 → after 0)
- inventory_db.inventory_request_supply_components: deleted 0 (before 0 → after 0)
- inventory_db.inventory_request_supply_plan_lines: deleted 13 (before 13 → after 0)
- inventory_db.inventory_request_supply_plans: deleted 7 (before 7 → after 0)
- inventory_db.inventory_reservation_items: deleted 4 (before 4 → after 0)
- inventory_db.inventory_reservations: deleted 9 (before 9 → after 0)
- inventory_db.inventory_stock_voucher_items: deleted 105 (before 105 → after 0)
- inventory_db.inventory_stock_vouchers: deleted 98 (before 98 → after 0)
- inventory_db.inventory_stock_ledger: deleted 112 (before 112 → after 0)
- inventory_db.inventory_stock_balances: deleted 27 (before 27 → after 0)
- inventory_db.inventory_batches: deleted 3 (before 3 → after 0)
- inventory_db.inventory_serial_numbers: deleted 3 (before 3 → after 0)
- inventory_db.inventory_adjustment_items: deleted 1 (before 1 → after 0)
- inventory_db.inventory_adjustments: deleted 1 (before 1 → after 0)
- inventory_db.inventory_transfer_items: deleted 2 (before 2 → after 0)
- inventory_db.inventory_transfers: deleted 1 (before 1 → after 0)
- inventory_db.inventory_physical_count_items: deleted 2 (before 2 → after 0)
- inventory_db.inventory_physical_counts: deleted 1 (before 1 → after 0)
- inventory_db.inventory_opening_stock_items: deleted 12 (before 12 → after 0)
- inventory_db.inventory_opening_stock: deleted 3 (before 3 → after 0)
- inventory_db.inventory_bom_version_lines: deleted 15 (before 15 → after 0)
- inventory_db.inventory_bom_versions: deleted 3 (before 3 → after 0)
- inventory_db.inventory_boms: deleted 3 (before 3 → after 0)
- inventory_db.inventory_item_attribute_values: deleted 161 (before 161 → after 0)
- inventory_db.inventory_item_uoms: deleted 72 (before 72 → after 0)
- inventory_db.inventory_item_attribute_options: deleted 3 (before 3 → after 0)
- inventory_db.inventory_barcode_tags: deleted 3 (before 3 → after 0)
- inventory_db.inventory_rfid_tags: deleted 1 (before 1 → after 0)
- inventory_db.inventory_reorder_rules: deleted 4 (before 4 → after 0)
- inventory_db.inventory_purchase_suggestions: deleted 3 (before 3 → after 0)
- inventory_db.inventory_item_import_maps: deleted 1 (before 1 → after 0)
- inventory_db.inventory_item_import_jobs: deleted 0 (before 0 → after 0)
- inventory_db.inventory_items: deleted 71 (before 71 → after 0)
- inventory_db.inventory_family_attribute_values: deleted 0 (before 0 → after 0)
- inventory_db.inventory_product_families: deleted 8 (before 8 → after 0)
- inventory_db.inventory_item_template_attributes: deleted 10 (before 10 → after 0)
- inventory_db.inventory_item_template_categories: deleted 9 (before 9 → after 0)
- inventory_db.inventory_item_templates: deleted 3 (before 3 → after 0)
- inventory_db.inventory_item_attributes: deleted 13 (before 13 → after 0)
- inventory_db.inventory_categories: deleted 26 (before 26 → after 0)
- inventory_db.inventory_audit_logs: deleted 195 (before 195 → after 0)
- erp:DELETE FROM erp_module_integration_requests WHERE brand_id=1 AND request_id IN (: affected 4
- erp:DELETE FROM erp_request_approvals WHERE request_id IN (4,9,10,11,12,13,14,165,16: affected 0
- erp:DELETE FROM erp_request_attachments WHERE request_id IN (4,9,10,11,12,13,14,165,: affected 0
- erp:DELETE FROM erp_request_comments WHERE request_id IN (4,9,10,11,12,13,14,165,166: affected 0
- erp:DELETE FROM erp_request_documents WHERE request_id IN (4,9,10,11,12,13,14,165,16: affected 0
- erp:DELETE FROM erp_request_events WHERE request_id IN (4,9,10,11,12,13,14,165,166,1: affected 43
- erp:DELETE FROM erp_request_items WHERE request_id IN (4,9,10,11,12,13,14,165,166,17: affected 18
- erp:DELETE FROM erp_request_module_links WHERE request_id IN (4,9,10,11,12,13,14,165: affected 19
- erp:DELETE FROM erp_requests WHERE brand_id=1 AND id IN (4,9,10,11,12,13,14,165,166,: affected 12

### 8. Rows preserved
- inventory_settings: 6
- inventory_warehouses: 6
- inventory_warehouse_locations: 25
- inventory_units: 9
- non-inventory erp_requests: 8 (before 8)
- blocked inventory-scoped erp_requests preserved: 135

### 9. Inventory ERP request IDs removed
`4, 9, 10, 11, 12, 13, 14, 165, 166, 172, 173, 174`

### 10. Non-Inventory request count before/after
8 → 8

### 11. Cross-module reference findings
135 inventory-scoped requests referenced by procurement_db (PO/PRN/sourcing). Not deleted. Sample:
- request_id=53 ← proc_pm_purchase_orders.erp_inventory_request_id, proc_pm_purchase_returns.erp_request_id, proc_pm_sourcing_requests.erp_request_id
- request_id=56 ← proc_pm_purchase_orders.erp_inventory_request_id, proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id, proc_pm_sourcing_requests.erp_request_id
- request_id=110 ← proc_pm_purchase_orders.erp_inventory_request_id, proc_pm_sourcing_requests.erp_request_id
- request_id=2 ← proc_pm_purchase_returns.erp_request_id
- request_id=16 ← proc_pm_purchase_returns.erp_request_id
- request_id=19 ← proc_pm_purchase_returns.erp_request_id
- request_id=34 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=35 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=36 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=37 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=38 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=39 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=40 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=41 ← proc_pm_purchase_returns.erp_request_id, proc_pm_purchase_returns.inventory_replacement_erp_request_id
- request_id=42 ← proc_pm_purchase_returns.erp_request_id, proc_pm_sourcing_requests.erp_request_id
- … (120 more)

### 12. Post-reset summary
- item_masters: 0
- categories: 0
- templates: 0
- attributes: 0
- families: 0
- boms: 0
- stock_balance_rows: 0
- on_hand_qty: 0
- reserved_qty: 0
- reservations: 0
- supply_plans: 0
- inbounds: 0
- outbounds: 0
- stock_vouchers: 0
- stock_ledger_rows: 0
- inventory_scoped_erp_requests: 135
- non_inventory_erp_requests: 8
- warehouses: 6
- locations: 25
- units: 9
- settings: 6

### 13. Orphan-check results
- item_uoms_without_item: 0
- balances_without_item: 0
- bom_lines_without_bom: 0
- reservation_items_without_header: 0

### 14. Smoke-test (SQL-level)
- Item Masters / Categories / Templates / Attributes / Families / BOM empty: PASS
- Inbound / Outbound operational rows empty: PASS
- Stock on-hand + reserved = 0: PASS
- Warehouses (6) / locations (25) / UOMs (9) / settings (6) selectable: PASS
- Non-Inventory ERP requests unchanged at 8: PASS
- Request Center Inventory-scoped rows: **135 remain** (procurement-blocked; not deleted)
- Evidence: `SMOKE_RESULTS.json`

### 15. Intentionally preserved
- settings, warehouses, locations, standard UOMs
- permissions/roles/module access (untouched)
- non-Inventory erp_requests
- procurement_db PRNs/POs/sourcing (untouched)
- 135 inventory-scoped erp_requests blocked by procurement hard refs

### 16. Could not safely delete
- Blocked erp_request IDs: `1, 2, 15, 16, 18, 19, 21, 22, 23, 25, 26, 27, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51, 53, 54, 55, 56, 57, 58, 59, 60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70, 71, 72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82, 83, 84, 85, 86, 87, 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114, 115, 116, 117, 118, 119, 120, 121, 122, 123, 129, 132, 133, 134, 135, 136, 137, 138, 139, 140, 141, 142, 143, 144, 145, 146, 147, 148, 149, 150, 151, 152, 153, 154, 155, 156, 157, 158, 159, 160, 161, 162, 163, 164`

### 17. Rollback instructions
1. Stop app traffic.
2. Restore inventory_db: `mysql -uroot -pmysql < "C:\Program Files\Ampps\backups\inventory_clean_slate_INV-CLEANSLATE-20260730-51414661\inventory_db_20260730_084527.sql"`
3. Restore inventory-owned erp rows from `C:\Program Files\Ampps\backups\inventory_clean_slate_INV-CLEANSLATE-20260730-51414661\erp_db_inventory_owned_20260730_084527.sql` (insert/replace as needed).
4. Re-validate counts against PRE_RESET_COUNTS.json.

### 18. PASS criteria
- targeted inventory_db business data removed: YES
- structural config preserved: YES
- non-Inventory requests unchanged: YES
- orphan rows: NONE
- stock quantities zero: YES
- inventory-scoped erp_requests fully cleared: NO (135 remain blocked)
- backups exist: YES

**Final: PASS_WITH_PRESERVED_BLOCKED_REQUESTS**
