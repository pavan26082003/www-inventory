# Artic Fox Initial Inventory — Installation Order

Local AMPPS only. brand_id=1, user_id=177.

## Prerequisites

1. PHP 7.4+, MySQL 8, CodeIgniter 4 app bootable from `www`
2. Databases `inventory_db` and `erp_db` reachable via existing Inventory/ERP configs
3. Brand 1 and user 177 active
4. Warehouses/locations/UOMs/settings already present (clean-slate masters empty or authorised replace)
5. Source workbooks at:
   - `writable/inventory_initial_data_sources/Packaging boxes.xlsx`
   - `writable/inventory_initial_data_sources/PL CONTAINERS DEMO SHEET.xlsx`

## Order

1. **Backup** `inventory_db` and `erp_db` (mysqldump) into `Ampps/backups/inventory_initial_data_<RUN_ID>/`
2. **Normalize sources** (optional if catalogs already present under the run evidence folder):
   - Python helpers under `writable/inventory_initial_data_<RUN_ID>/` (`normalize_sources.py`, `build_*_catalog.py`)
3. **Import masters + BOMs + opening stock**
   ```bash
   php Inventory/CLI/InitialData/run_import.php
   ```
   Uses warehouse_id=5 / location_id=12 (MAIN-WH for branch_id=1).
4. **Validation suite + Proc/Finance fixtures**
   ```bash
   php Inventory/CLI/InitialData/run_validation_suite.php
   ```
5. **Reports**
   ```bash
   php Inventory/CLI/InitialData/build_reports.php
   ```
6. Review `writable/inventory_initial_data_<RUN_ID>/INITIAL_DATA_REPORT.md` — must show PASS.

## Notes

- Do not run import against production.
- Do not invent GST/PAN/bank identifiers.
- Temporary AFVAL validation transactions are cleaned by the suite; permanent masters remain.
