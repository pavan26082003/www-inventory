# Inventory initial data (Artic Fox)

Permanent CLI runners live under `Inventory/CLI/InitialData/`.

| Script | Purpose |
|---|---|
| `run_import.php` | Categories, attributes, templates, families, Item Masters (packaging + IoT), BOMs (approve), opening stock |
| `run_validation_suite.php` | Seven live scenarios + Procurement/Finance fixtures + cleanup |
| `build_reports.php` | Field coverage matrix + INITIAL_DATA_REPORT |

Execution evidence is written to `writable/inventory_initial_data_<RUN_ID>/`.

See `INSTALLATION_ORDER.md` and `ROLLBACK.md`.
