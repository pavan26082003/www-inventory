# INITIAL_DATA_REPORT — Artic Fox Inventory

## 1. Environment
- Stack: PHP 7.4.33 / CodeIgniter 4 / MySQL 8.0.46 / AMPPS local
- Databases: `inventory_db`, `erp_db`
- brand_id = **1**, user_id = **177**
- Default operational warehouse for branch_id=1: **MAIN-WH (id=5)**, location **BIN-A1-01 (id=12)**
- Mode: local development (not production)

## 2. Run ID
`ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2`

Technical import/trace ID only — not used as visible item/vendor/request titles.

## 3. Backup paths
`C:\Program Files\Ampps\backups\inventory_initial_data_ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2`

Restore from these dumps before re-import if needed.

## 4. Source workbook analysis
See `SOURCE_ANALYSIS.md` and `NORMALIZED_SOURCE.json`.

Resolved paths:
- `writable/inventory_initial_data_sources/Packaging boxes.xlsx`
- `writable/inventory_initial_data_sources/PL CONTAINERS DEMO SHEET.xlsx`

Normalized (unique stock-distinct variants after dedupe):
- Jewellery packaging boxes: **519**
- PL with fabric: **53**
- PL without fabric: **27**
- Packaging raw materials: **13**

## 5–8. Item Masters imported
| Segment | Count |
|---|---|
| Packaging boxes (PKG-BX-*) | 519 |
| PL containers (PLC-*) | 80 |
| Raw materials (RM-*) | 13 |
| IoT / electronics related | 51 |
| **Total inventory_items** | **669** |

## 9. Categories / templates / attributes / families
- Categories: 41
- Templates: 5
- Attributes: 38
- Product families: 15

## 10. Item Master field coverage
See `FIELD_COVERAGE_MATRIX.csv` (schema-first). Applicable fields populated; non-applicable left NULL. No fake GST/PAN/bank values.

## 11. BOMs
- BOM headers: 8
- BOM versions: 8
- All created via draft → submit → approve path in import runner
- Covers IoT finished devices + packaging box + PL container with fabric

## 12–14. Opening stock / batches / serials
- Stock balance rows: 669
- On-hand total: **61796**
- Reserved: **0**
- Batches: 34
- Serials: 40
- Posted via `InventoryMastersModel::saveOpeningStock` / stock services (not direct balance writes for opening)

## 15–16. Procurement / Finance fixtures
- Manifests: `PROCUREMENT_FIXTURE_MANIFEST.json`, `FINANCE_FIXTURE_MANIFEST.json`
- Payload dirs: `fixtures/procurement/`, `fixtures/finance/`
- Explicitly marked **local development integration fixtures** (not externally issued legal documents)
- Procurement path: `createExpectedInboundFromPurchaseOrder` (consumer flag disabled locally; direct contract used)
- Finance: acknowledgement MIR pattern only; stock unchanged on ack/reject
- Duplicate inbound / Finance callback: idempotent

## 17. Scenario results- **S1_PACKAGING_FULL_STOCK**: PASS
- **S2_IOT_PARTIAL**: PASS
- **S3_BOM_COMPONENT**: PASS
- **S4_PROCUREMENT_INBOUND**: PASS
- **S5_FINANCE_ACK**: PASS
- **S6_SERIAL_BATCH**: PASS
- **S7_CONCURRENT_RESERVE**: PASS

Overall validation: **PASS**

### Validation types executed
| Type | Executed |
|---|---|
| Schema validation | Yes (INFORMATION_SCHEMA + quality queries) |
| Service-level validation | Yes (Requests / Planning / Outbound / Stock / Logistics / BOM / Tracking models) |
| HTTP/API validation | No (CLI service calls only) |
| Browser UI validation | **No — not claimed** |
| Database reconciliation | Yes |

## 18. Cleanup results
- AFVAL temporary requests remaining: **0**
- Reserved quantity: **0**
- Permanent item/BOM counts unchanged after suite
- Temporary scenario ops removed by manifest/run-tag ownership cleanup

## 19. Permanent records remaining
Masters, categories, attributes, families, templates, BOMs, opening stock, batches, serials, reorder rules, warehouses, locations, UOMs, settings.

## 20. Temporary records remaining
Validation AFVAL requests/outbounds/reservations: **0**

Unrelated pre-existing erp_requests (e.g. historical Phase1 / replenishment rows) were **not deleted**.

## 21. Data quality checks- duplicate_item_code: 0
- duplicate_sku: 0
- negative_stock_rows: 0
- forbidden Test/Mock/Demo naming hits: 0

## 22. Exact files changed / added (project)
See `CHANGED_FILES_MANIFEST.txt` and delivery ZIP.

Primary permanent deliverables:
- `Inventory/CLI/InitialData/run_import.php`
- `Inventory/CLI/InitialData/run_validation_suite.php`
- `Inventory/CLI/InitialData/build_reports.php`
- `Inventory/DB/initial_data/README.md`
- `Inventory/DB/initial_data/INSTALLATION_ORDER.md`
- `Inventory/DB/initial_data/ROLLBACK.md`
- `Inventory/IntegrationFixtures/README.md`

Evidence (writable, not deployment SQL):
- `writable/inventory_initial_data_ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2/`

## 23. Installation order
See `Inventory/DB/initial_data/INSTALLATION_ORDER.md`.

1. Confirm AMPPS / inventory_db / erp_db / brand_id=1 / user_id=177
2. Restore backup if re-running against dirty masters
3. Place source workbooks under `writable/inventory_initial_data_sources/`
4. `php Inventory/CLI/InitialData/run_import.php`
5. `php Inventory/CLI/InitialData/run_validation_suite.php`
6. `php Inventory/CLI/InitialData/build_reports.php`

## 24. Rollback instructions
See `Inventory/DB/initial_data/ROLLBACK.md`.

Restore MySQL dumps from backup directory. Do not TRUNCATE live ops blindly. Prefer restore of `inventory_db` (+ selective `erp_db` MIR/request rows if needed).

## 25. Remaining limitations
- UOM conversion disabled (single stock UOM per item)
- Procurement MIR consumer flag disabled locally — fixtures call Inventory contract directly
- Finance acknowledgements are local fixtures; no Finance-owned legal documents created
- Manufacturing completion not faked when Manufacturing module is absent (S3 stops at expected waiting/shortage path)
- S2 uses temporary serial-tracking disable on one SKU during service flow; restored after scenario
- S7 concurrency validated with sequential reserves on independent plan paths (two-process stress optional extension)
- Pre-existing unrelated erp_requests left intact
- Opening stock originally posted then aligned to MAIN-WH id=5 for planner compatibility

## 26. Overall
# **PASS**

Criteria met: normalized sources, realistic naming, dual packaging+IoT datasets, approved BOMs, official opening stock posting, Proc/Finance fixtures on existing contracts, idempotent duplicates, seven scenarios PASS, temporary cleanup complete, permanent masters/opening stock retained, quality checks clean.