# Inventory Workflow Audit Report

**Report date:** 2026-08-04 14:02:22 +05:30  
**Project:** `C:\Program Files\Ampps\www`  
**Scope:** Inventory/Warehouse, Procurement handoff, Finance dependency, ERP integration runtime, current database integrity, and retained test evidence  
**Mode for this consolidation:** Diagnostic/read-only. No application or database record was changed while producing this file.

This is the single consolidated report requested by the user. It supersedes separate narrative summaries for decision-making, while retaining links to the underlying evidence files.

## 1. Executive summary

### Overall result

The Inventory core is materially functional and its current stock data is internally consistent. Warehouse defaults, location scope checks, putaway posting, reservation/outbound safeguards, and stock reconciliation have executed evidence. The complete Procurement-to-Inventory-to-Finance workflow is **not production-ready** because existing Procurement lines do not map to Inventory Item Masters, historical integration messages remain unprocessed, and most Finance submodule routes still point to the wrong PHP namespace.

The system is safe for continued workflow development in a controlled local or cloned environment. It should not be treated as a dependable production purchase-to-pay workflow until the P1 items below are corrected and rerun under production-like authentication and PHP 7.4.

### Current issue count

| Severity | Count | Meaning |
|---|---:|---|
| Critical | 0 | No current stock corruption or confirmed cross-brand data leak was found. |
| High | 4 | Cross-module blockers or deployment security risks. |
| Medium | 7 | Governance, coverage, schema-hardening, regression, and UI consistency issues. |
| Low | 1 | Non-blocking runtime/framework warning. |

### What was actually tested

- Inventory health, Inventory page startup, Warehouse Setup workspace, and Putaway workspace returned HTTP 200 on 2026-08-04.
- Procurement configured-database probe returned HTTP 200 with `success:true` and database `procurement_db`.
- Finance health returned HTTP 200, while three Finance submodule resource endpoints returned HTTP 404.
- Fifty-three Inventory/controller/API/config PHP files passed `php -l` using PHP 8.2.31.
- Current MySQL 8.0.46 integrity queries returned zero route, stock, receipt, putaway, outbound-quantity, serial-scope, and location-scope inconsistencies across the checks listed in section 8.
- Retained isolated evidence proves 20/20 warehouse/putaway scenarios, 16 successful Procurement-to-Inventory UAT checks, five extended outbound scenarios, eighteen request workflow regression checks, and four focused outbound defect regressions.
- A previous authenticated browser pass covered Warehouse Locations, Storage Profiles, Putaway, Item Locator, inbound assignment, light/dark themes, mobile width, and console errors.

### Workflows blocked or not fully verified

- Existing Procurement PO receiving is blocked by missing Item Master mapping: 21 PO lines, 0 mappings, 0 PO-linked inbounds.
- Forty-two ERP module integration messages remain `pending` or `processing`; the worker exists, but scheduled write-mode operation and backlog replay were not demonstrated.
- Batch/serial/expiry receiving is implemented in current source but was not executed in the retained Procurement UAT, which used untracked items.
- Current live data has no outbound demands or releases, so current-state outbound reconciliation is structurally clean but has no live demand/release population to exercise.
- Production authentication, permissions, cross-brand browser behavior, concurrency under multiple processes, and the full UI surface were not tested in this consolidation.
- PHP 7.4.33 was not available; PHP 8.2 linting is not proof of PHP 7.4 runtime compatibility.

## 2. Test environment

| Item | Value |
|---|---|
| Project path | `C:\Program Files\Ampps\www` |
| Framework | CodeIgniter 4 |
| CLI PHP actually used | PHP 8.2.31 |
| Target PHP | PHP 7.4.33 |
| MySQL | 8.0.46 |
| Databases inspected | `inventory_db`, `procurement_db`, `finance_db`, `erp_db` |
| Web endpoint | `http://localhost/index.php` |
| Browser evidence | Codex in-app browser, retained run dated 2026-07-31 |
| Authentication identity | Inventory Admin/development fallback external user 177; no production identity supplied |
| Brand/branch | Brand 1; branch 1 and branch 2 data inspected; UAT used brand 1/branch 1 |
| Report timestamp | 2026-08-04 14:02:22 +05:30 |
| Git requirement | None; no repository/worktree assumption used |

Current entity counts:

| Entity | Count |
|---|---:|
| Active stockable Item Masters | 669 |
| Warehouses | 6 |
| Locations | 36 |
| Storage-rule masters | 1 |
| Storage-rule assignments | 1 |
| Inbound deliveries | 4 |
| Receipt events | 4 |
| Putaway tasks | 4 |
| Outbound demands/releases | 0 / 0 |
| Outbound dispatches | 1 |
| Stock balances | 672 |
| Stock vouchers | 696 |
| Stock ledger rows | 789 |

## 3. Workflow test matrix

Results use only `PASS`, `FAIL`, `BLOCKED`, `NOT IMPLEMENTED`, and `NOT TESTED`.

| Area | Test | Result | Evidence | Notes |
|---|---|---|---|---|
| Startup | Inventory API health | PASS | HTTP 200 JSON, `success:true` | Executed 2026-08-04. |
| Startup | Inventory module page | PASS | HTTP 200 HTML | Executed 2026-08-04. |
| Startup | Warehouse Setup workspace | PASS | HTTP 200 JSON | Returned summary, warehouses, branches, managers, capabilities, structural types, roles, and routes. |
| Startup | Putaway workspace | PASS | HTTP 200 JSON | Returned warehouses, locations, task statuses, and summary. |
| Routing | Inventory route registration | PASS | `php spark routes`; inbound/putaway static suite | No confirmed same-method/full-path Inventory duplicate was found. |
| Routing | API returns JSON | PASS | Health/setup/putaway probes | Covered selected endpoints, not every endpoint. |
| Routing | Invalid location save | PASS | Retained HTTP 422 evidence | Empty location payload was controlled validation, not an HTML error. |
| Routing | All invalid IDs and 400/403/404 cases | NOT TESTED | No complete authenticated matrix | Must be run after production auth setup. |
| Warehouse Setup | Default inbound route per active warehouse | PASS | Current SQL: 0 missing across 6 active warehouses | Each warehouse has one active `receiving_stage`. |
| Warehouse Setup | Separate outbound default | PASS | Current SQL: 0 missing, 0 shared IDs | Each warehouse has one active `outbound_stage`; default IDs are distinct. |
| Warehouse Setup | Default stages protected | PASS | Source review and current routes | System-managed defaults are blocked from normal-location edits. |
| Warehouse Setup | Search/filter/add/edit/capabilities UI | NOT TESTED | Page/source review only in this pass | Previous browser run covered page rendering, not the full CRUD matrix. |
| Warehouse Setup | Readiness/governance | BLOCKED | All 6 warehouses are `requires_review`, `pending`, `setup_required` | Routing is ready, but governance review/activation is incomplete. |
| Layout | Zone/rack/shelf/bin/pallet/floor destinations | PASS | 20/20 isolated service suite | Includes structural and final stock-holding destinations. |
| Layout | Wrong warehouse/branch and structural target rejection | PASS | Isolated putaway suite | Wrong warehouse, wrong branch, structural zone, inactive, and blocked targets rejected. |
| Layout | Cross-scope parent and active-route integrity | PASS | Current SQL: 0 problems | Read-only current-state result. |
| Layout | Occupied location deactivation | PASS | Isolated putaway suite | Rejected as expected. |
| Layout | Location-template assignment | BLOCKED | 10 active templates, 0 assigned locations | Capability exists, current data is not configured. |
| Storage Rules | Page load | PASS | Retained authenticated browser evidence | Older run showed real counts and no console errors. |
| Storage Rules | Rule enforcement during putaway | PASS | Bin/pallet/floor/bulk compatibility tests | Wrong storage type rejected. |
| Storage Rules | Split putaway using effective rules | PASS | 60/30/10 and 18/12 split evidence | Voucher/ledger/balance reconciled. |
| Storage Rules | Precedence and current coverage | BLOCKED | 54 covered, 615 uncovered | One confirmed family rule plus three active item overrides; no company default. |
| Storage Rules | Full CRUD/status/precedence browser matrix | NOT TESTED | Source review only | Requires authenticated stateful tests. |
| Inbound | Manual inbound reason and Item Master lines | PASS | Current source and previous API/browser evidence | Duplicate manual items are blocked client-side and model-side. |
| Inbound | PO import to expected lines | PASS | Clone-only UAT: 3/3 mapped fixture lines | Proves the code path when Procurement uses real Item Master codes. |
| Inbound | Existing Procurement PO import | BLOCKED | 21 live PO lines, 0 mappings | All four current inbounds are `manual_receipt`; no PO-linked inbound exists. |
| Inbound | Gate-in and authoritative receipt wave | PASS | UAT: 48 accepted units, one three-line receipt event | Retry was idempotent. |
| Inbound | Over-receipt/disposition validation | PASS | Source checks plus executed UAT/static checks | Current integrity has 0 disposition or over-receipt mismatches. |
| Inbound | Internal lot/serial/expiry workflow | NOT TESTED | Current source implements `prepareTracking()` | No current executed tracked-item E2E evidence was found. |
| Inbound | Quarantine/damaged/rejected posting | PASS | Putaway suite and current integrity | Exception quantities did not become available stock. |
| Inbound | Purchase-return/replacement unaffected | NOT TESTED | Previous static boundary only | Requires fresh cross-module E2E. |
| Putaway | Task creation/detail/manual destinations | PASS | 20/20 service suite and browser page evidence | Current database has 4 tasks and 0 reconciliation failures. |
| Putaway | Split and partial confirmation | PASS | Executed clone scenarios | Partial task state remained correct after first confirmation. |
| Putaway | Duplicate confirmation | PASS | One voucher after retry | Idempotent recovery verified. |
| Putaway | Capacity/profile/branch/warehouse guards | PASS | Executed service suite | All selected rejection cases passed. |
| Putaway | Concurrent process confirmation | NOT TESTED | Source has in-progress/locking guards | No two-process putaway confirmation evidence. |
| Outbound planning | Request scoping and approval gates | PASS | 18/18 regression checks | Foreign HRMS/Finance requests hidden; missing confirmation/reason blocked. |
| Outbound planning | Partial/full release and reservation | PASS | Five-scenario extended suite | Partial, short-pick, cancel, return, concurrency scenarios passed and cleaned up. |
| Outbound planning | Current live demand/release totals | NOT TESTED | Current counts are 0/0 | Integrity query has no populated current rows to exercise. |
| Outbound execution | Pick/pack/stock issue idempotency | PASS | Extended suite and focused regressions | Duplicate stock-out returned `already_posted`. |
| Outbound execution | Gate/POD/return scenarios | PASS | Extended suite retained evidence | Test fixtures were cleaned up. |
| Outbound execution | Full current browser workflow | NOT TESTED | No current interactive run | Previous browser coverage focused warehouse/putaway. |
| UI | Warehouse/putaway/item-locator light/dark/mobile | PASS | Seven screenshots and browser report | No console warnings/errors in the retained final pass. |
| UI | Full Inventory page surface | NOT TESTED | 61 view files exist | No all-page browser matrix was run. |
| UI | Theme-token compliance | FAIL | 558 hex literals across 41 of 61 Inventory views | Static count; the worst legacy pages are listed in section 6. |
| Database | Stock/location/receipt/putaway/outbound integrity | PASS | Current SQL: 0 inconsistencies in 23 business-integrity checks | See section 8. |
| Database | Referential constraints | FAIL | 0 foreign keys in `inventory_db` | Application validation exists, but database-level protection is absent. |
| PHP | Current-source lint | PASS | 53/53 files on PHP 8.2.31 | Syntax only. |
| PHP | PHP 7.4 runtime compatibility | BLOCKED | PHP 7.4 executable unavailable | Must execute with PHP 7.4.33. |

## 4. Defects

### DEF-001 — Finance submodule routes use an unmapped namespace

- **Severity:** High
- **Area:** Finance API / Inventory-Finance integration
- **Title:** Finance health works, but resource submodule endpoints route to `APIs\V1\finance`
- **Status:** Confirmed
- **Reproduction:** Request `GET /index.php/api/v1/finance/company-setup/resources`, `/gl/resources`, or `/inventory-finance/resources`.
- **Expected:** JSON response from the corresponding Finance controller.
- **Actual:** HTTP 404 for all three. `GET /api/v1/finance/health` returns HTTP 200 because it uses a different route group.
- **Affected file:** `app/Config/FinanceApiSubModuleRoutes.php:9`
- **Controller namespace evidence:** `API/V1/finance/FinanceHealthApiController.php:3` and peer controllers declare `Api\V1\finance`.
- **Affected tables:** None directly; blocked callers may prevent Finance mirrors/accounting workflows.
- **API evidence:** 200 for health; 404 for three resource endpoints.
- **Risk:** Inventory-to-Finance setup, mapping, accounting, or reporting calls can appear unavailable despite working controller files.
- **Recommended correction:** Change the submodule route namespace to `Api\V1\finance`, regenerate routes, and probe every registered Finance resource route.
- **Regression required:** GET resources/list/show plus controlled POST/PUT/status tests for all thirteen Finance submodules.

### DEF-002 — Inbound static regression suite is stale

- **Severity:** Medium
- **Area:** Test reliability
- **Title:** Two assertions still describe the pre-tracking/pre-UI-refactor implementation
- **Status:** Confirmed
- **Reproduction:** Run `php tests/inventory/inbound_putaway/run_static_validation.php`.
- **Expected:** Assertions describe current intended behavior.
- **Actual:** 19/21 pass. “Tracked receipt is fail-closed” fails because tracked receiving is now implemented through `InventoryInboundReceivingModel::prepareTracking()`. “Manual inbound item editor exists” looks for obsolete data attributes while the current page uses `data-item-search`, `data-add-item`, and `data-manual-items`.
- **Affected file:** `tests/inventory/inbound_putaway/run_static_validation.php`
- **Affected production files:** None proven defective by these two failures.
- **Risk:** CI reports false failures and may conceal genuine regressions.
- **Recommended correction:** Replace the fail-closed assertion with tracking persistence/validation checks and update the UI selectors to the current contract.
- **Regression required:** Static checks plus a disposable-database tracked receipt/putaway test.

### DEF-003 — Inventory views contain widespread hardcoded color literals

- **Severity:** Medium
- **Area:** UI/theme consistency
- **Title:** Legacy pages bypass global theme tokens
- **Status:** Confirmed by static scan; visual impact not checked on every page
- **Reproduction:** Scan `app/Views/Inventory/**/*.php` for CSS hex literals.
- **Expected:** Theme values use shared Inventory design tokens.
- **Actual:** 558 literals across 41 of 61 view files.
- **Most affected files:** Tracking Batches (92), Barcode Labels (86), Serial Numbers (77), RFID Tags (68), Stock Adjustment (66), Physical Stock Count (65), Reorder Rules (54).
- **Risk:** Dark-mode contrast drift, inconsistent branding, and harder theme maintenance.
- **Recommended correction:** Migrate page CSS to `--inv-*` tokens in controlled page groups; do not perform a global blind replacement.
- **Regression required:** Light/dark screenshots, WCAG contrast checks, and no-overflow checks for each migrated page.

### DEF-004 — PHP 8.2 framework deprecation appears during CLI UAT

- **Severity:** Low
- **Area:** Runtime compatibility/noise
- **Title:** `filter_var()` receives a null options argument
- **Status:** Confirmed during the isolated UAT
- **Actual error:** Deprecation from `system/HTTP/RequestTrait.php:338` under PHP 8.2.31.
- **Risk:** Log noise now; future strict runtimes may escalate it.
- **Recommended correction:** Upgrade/patch the framework compatibly after PHP 7.4 support policy is decided.
- **Regression required:** CLI and HTTP smoke tests on both supported PHP versions.

### RESOLVED-001 — Inbound UOM column mismatch

- **Previous defect:** The inbound expected-line reader queried `inventory_units.unit_code`, while the installed schema uses `unit_short_name`.
- **Observed impact:** Expected rows were inserted but the reader returned none.
- **Correction present:** `unit_short_name AS unit_code` in `InventoryInboundWorkflowModel.php` and `InventoryLogisticsModel.php`.
- **Evidence:** The rerun mapped 3/3 PO fixture lines and completed receipt/putaway; the UOM compatibility assertion passes.

### RESOLVED-002 — Older integration audit P0 items

The following earlier findings are no longer current:

- Procurement default database now resolves to `procurement_db`; `/procurement/test-db` returns success.
- `Config\ErpIntegration` now exists.
- `ProcurementItemReferenceModel` now exists.
- Active Finance, Inventory, and Procurement subscription records now exist for three brand/branch contexts.
- A real integration command/worker and retry/dead-letter runtime store now exist. Scheduling and backlog processing remain operational gaps, not missing-code gaps.
- Finance health now resolves under the singular `Api` namespace. The submodule route file remains defective as described in DEF-001.

## 5. Configuration and data problems

### DATA-001 — Existing Procurement items are not mapped to Inventory Item Masters

- **Severity:** High / P1
- **Type:** Missing master-data mapping
- **Current evidence:** 13 POs, 21 PO lines, 0 mapped lines, 12 POs with `inventory_sync_status=pending`, 0 PO-linked inbounds.
- **Expected:** Procurement lines carry an Inventory Item Master ID or a code/SKU governed by one authoritative mapping table.
- **Actual:** Code/name lookup cannot resolve any current line. All four current Inventory inbounds are manual receipts.
- **Required action:** Add an explicit Procurement-to-Inventory item mapping workflow, validate it during PO creation, backfill approved mappings, and retry PO-to-inbound messages idempotently.

### OPS-001 — Integration backlog is not being closed

- **Severity:** High / P1
- **Type:** Operations/runtime configuration
- **Current evidence:** 30 `processing` and 12 `pending` MIR rows. Oldest processing row: 2026-06-23; oldest pending row: 2026-06-06.
- **Distribution:** Finance 19 processing + 8 pending; Procurement 11 processing + 2 pending; Inventory 2 pending.
- **Code state:** `integrations:consume` and `IntegrationConsumerWorker` exist. The worker defaults to no-write inspection and requires explicit write authorization/new-message boundaries.
- **Required action:** Configure a supervised scheduled worker, establish the new-message boundary, inspect before write mode, reconcile historical rows separately, and monitor retry/dead-letter counts.

### SEC-001 — Development identity fallbacks are enabled

- **Severity:** High if accessible outside local development / P0 deployment gate
- **Type:** Security configuration
- **Evidence:** `InventoryModule::$developmentMode = true` and `Procurement::$developmentMode = true`; fallback external user ID 177.
- **Required action:** Environment-gate or disable these settings before any shared/UAT/production deployment; verify unauthenticated requests fail closed.

### CFG-001 — Warehouse governance is incomplete

- **Severity:** Medium / P2
- **Evidence:** All six active warehouses have correct distinct inbound/outbound default routes, but all are `requires_review`, `review_state=pending`, `operational_status=setup_required`.
- **Interpretation:** This is a configuration/governance state, not a routing defect.
- **Required action:** Review warehouse masters, capabilities, location classifications, and activate only after readiness checks pass.

### CFG-002 — Item storage-rule coverage is incomplete

- **Severity:** Medium / P2
- **Evidence:** 669 active stockable items; one active confirmed family assignment and three active item overrides; 54 items covered and 615 uncovered; no active company-default rule.
- **Required action:** Confirm verified company/category/template/family rules without generating filler data. Preview coverage and conflicts before activation.

### CFG-003 — Location templates are not assigned

- **Severity:** Medium / P2
- **Evidence:** 10 active location templates, 0 assignments in `inventory_warehouse_location_settings`; 12 of 36 settings are reviewed/confirmed.
- **Required action:** Assign templates to verified bins/pallet/floor locations and review legacy direct settings. Preserve the distinct concepts of item rule and location capability.

### CFG-004 — Finance item accounting mapping is empty

- **Severity:** Medium / P2
- **Evidence:** 0 rows in `finance_item_accounting_mappings`.
- **Risk:** Inventory quantities may be correct while GRN valuation, adjustments, COGS, and account postings remain unmapped.
- **Required action:** Establish item/category default ledgers, exceptions, mapping approval, and reconciliation before automated Inventory financial posting.

## 6. UI/UX problems and verified behavior

### Verified browser behavior

The retained authenticated browser pass reported PASS for Warehouse Locations, Storage Profiles, Inbound Putaway, Item Locator, inbound assignment, light theme, dark theme, responsive 390px width, and final console state. Wide tables scrolled inside their wrappers without document-level horizontal overflow.

Fake logistics/POD fallback data was removed in an earlier implementation pass. Current tracking pages should show honest empty/manual/GPS-not-connected states instead of simulated positions. Live GPS remains not implemented, which is expected behavior rather than a defect.

### Remaining UI problem

Theme-token compliance is inconsistent: 41 of 61 Inventory views contain hardcoded hex colors. This conflicts with the intended global token and dark-theme policy. Full page-by-page console, loading, empty, no-results, error/retry, permission-denied, modal/backdrop/Escape, pagination, and responsive tests were not executed.

## 7. Security and scope findings

- Development identity fallback is the main confirmed deployment risk; see SEC-001.
- The extended outbound suite confirmed that a foreign HRMS/Finance request is hidden and a foreign request ID is rejected with “This request does not belong to Inventory.”
- Warehouse/putaway tests confirmed wrong brand/branch/warehouse destinations are rejected.
- Current database checks found zero route/location, stock/location, branch/location, parent, or serial scope mismatches.
- Most Inventory APIs inherit `InventoryBaseController`/`Security_Controller`. The Manufacturing callback is separately disabled by default and uses a shared integration key, but it was only source-reviewed here.
- A complete permission matrix was not executed. Production roles, cross-brand sessions, CSRF behavior, unauthenticated API access, and IDOR cases remain NOT TESTED.
- The isolated Procurement-to-Inventory UAT used disposable database clones and did not alter live Procurement, Finance, ERP, or stock records.

## 8. Database integrity findings

### Current results

All of the following returned zero problematic rows:

- missing active receiving routes
- missing active outbound routes
- shared inbound/outbound default locations
- duplicate active route codes
- active route/location scope or status mismatches
- cross-warehouse/cross-brand parent links
- duplicate active primary location roles
- stock balances with invalid locations
- stock/location branch mismatches
- negative on-hand/reserved/available quantities
- available quantity formula mismatches
- overconsumed/overreleased reservation items
- receiving disposition mismatches
- accepted or exception overposting
- expected-line over-receipts
- putaway confirmed above planned quantity
- completed putaway missing voucher/item/ledger links
- putaway task-line/allocation quantity mismatches
- release-line quantity-order violations
- dispatch-line quantity-order violations
- demand/release total mismatches
- serial/location scope mismatches

The main schema-hardening issue is that `inventory_db` has **zero foreign-key constraints**. The application performs many explicit checks, and current data is clean, but MySQL does not protect orphan creation if a future code path omits those checks.

### Read-only diagnostic SQL

The core repeatable checks are shown below. They do not modify data.

```sql
-- Warehouse default-stage completeness and separation.
SELECT w.id, w.warehouse_code,
       SUM(r.status='active' AND r.route_code='receiving_stage') AS inbound_routes,
       SUM(r.status='active' AND r.route_code='outbound_stage') AS outbound_routes,
       COUNT(DISTINCT CASE WHEN r.status='active'
         AND r.route_code IN ('receiving_stage','outbound_stage')
         THEN r.location_id END) AS distinct_default_stages
FROM inventory_db.inventory_warehouses w
LEFT JOIN inventory_db.inventory_warehouse_routes r
  ON r.brand_id=w.brand_id AND r.warehouse_id=w.id
WHERE w.status='active'
GROUP BY w.id, w.warehouse_code;

-- Stock integrity.
SELECT
  SUM(quantity_on_hand < 0 OR reserved_quantity < 0 OR available_quantity < 0) AS negative_rows,
  SUM(ABS(available_quantity-(quantity_on_hand-reserved_quantity)) > 0.0001) AS formula_mismatches
FROM inventory_db.inventory_stock_balances
WHERE status='active';

-- Invalid stock locations.
SELECT COUNT(*) AS invalid_stock_locations
FROM inventory_db.inventory_stock_balances sb
LEFT JOIN inventory_db.inventory_warehouse_locations l ON l.id=sb.location_id
WHERE sb.status='active'
  AND (sb.location_id IS NULL OR l.id IS NULL
       OR l.brand_id<>sb.brand_id OR l.warehouse_id<>sb.warehouse_id);

-- Receiving reconciliation.
SELECT COUNT(*) AS receiving_mismatches
FROM inventory_db.inventory_inbound_receiving_lines
WHERE ABS(received_qty-(accepted_qty+damaged_qty+rejected_qty))>0.0001
   OR posted_quantity>accepted_qty+0.0001
   OR exception_posted_quantity>damaged_qty+rejected_qty+0.0001;

-- Putaway posting-link reconciliation.
SELECT COUNT(*) AS bad_completed_putaway
FROM inventory_db.inventory_putaway_allocations a
LEFT JOIN inventory_db.inventory_stock_vouchers v ON v.id=a.stock_voucher_id
LEFT JOIN inventory_db.inventory_stock_voucher_items vi ON vi.id=a.stock_voucher_item_id
LEFT JOIN inventory_db.inventory_stock_ledger sl ON sl.id=a.stock_ledger_id
WHERE a.status='completed'
  AND (v.id IS NULL OR vi.id IS NULL OR sl.id IS NULL);

-- Outbound quantity ordering.
SELECT COUNT(*) AS bad_dispatch_lines
FROM inventory_db.inventory_outbound_dispatch_lines
WHERE status='active'
  AND (picked_qty>requested_qty+0.0001
    OR packed_qty>picked_qty+0.0001
    OR dispatched_qty>packed_qty+0.0001
    OR delivered_qty+returned_qty>dispatched_qty+0.0001);

-- Procurement line mapping coverage.
SELECT COUNT(*) AS po_lines,
       SUM(CASE WHEN EXISTS (
         SELECT 1 FROM inventory_db.inventory_items i
         WHERE i.brand_id=po.brand_id
           AND ((COALESCE(poi.item_code,'')<>'' AND
                (i.item_code=poi.item_code OR i.sku=poi.item_code))
             OR (COALESCE(poi.item_name,'')<>'' AND i.item_name=poi.item_name))
       ) THEN 1 ELSE 0 END) AS mapped_po_lines
FROM procurement_db.proc_pm_purchase_orders po
JOIN procurement_db.proc_pm_purchase_order_items poi ON poi.po_id=po.id;

-- Integration backlog.
SELECT LOWER(target_module) AS target_module, request_status,
       COUNT(*) AS rows_count, MIN(created_at) AS oldest
FROM erp_db.erp_module_integration_requests
WHERE request_status IN ('pending','processing','failed')
GROUP BY LOWER(target_module), request_status;

-- Database referential constraints.
SELECT COUNT(*) AS inventory_foreign_keys
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA='inventory_db';
```

## 9. PHP 7.4 compatibility findings

- Fifty-three Inventory model/controller/API/config files passed syntax lint under PHP 8.2.31.
- A targeted source scan found no obvious use of `match`, nullsafe `?->`, PHP attributes, `str_contains`, `str_starts_with`, `str_ends_with`, `array_is_list`, or `get_debug_type` in the inspected Inventory paths.
- Typed properties, nullable typed properties, return types, and arrow functions used by the module are valid in PHP 7.4.
- This does **not** prove PHP 7.4.33 compatibility. PHP 8.2 accepts syntax and library behavior that PHP 7.4 may reject.
- The required final proof is lint plus runtime smoke/UAT using an actual PHP 7.4.33 executable with the same mysqli/mysqlnd extensions.
- The current PHP 8.2 deprecation in `RequestTrait.php` is documented under DEF-004.

## 10. Recommended repair order

### P0 — deployment/security gate

1. Disable or environment-gate Inventory and Procurement development identities before any shared or production deployment.
2. Confirm unauthenticated web/API requests redirect or return controlled JSON 401/403 without fallback identity.

### P1 — workflow blockers

1. Build and approve Procurement-to-Inventory Item Master mapping; backfill the 21 existing PO lines.
2. Fix `FinanceApiSubModuleRoutes.php` to use `Api\V1\finance`; run the complete Finance API route matrix.
3. Configure `integrations:consume` in supervised write mode for new messages, then separately inspect/reconcile the 42 historical pending/processing rows.
4. Retry PO vendor-accepted events only after mapping, and reconcile each completed MIR to a real Inventory inbound target ID.
5. Execute a tracked batch, serial, expiry, quarantine, and split-putaway UAT against disposable databases.

### P2 — correct/configure behavior

1. Review and activate the six warehouses after capability/readiness review.
2. Expand verified Item Storage Rule coverage from 54 items; avoid generic filler rules.
3. Assign Location Templates to real locations and review the remaining location settings.
4. Populate Finance item accounting mappings before enabling financial event automation.
5. Design additive foreign keys or equivalent integrity controls, beginning with new workflow tables and nullable-reference cleanup.
6. Update the stale inbound static regression suite.
7. Migrate legacy Inventory pages from hardcoded colors to global tokens in small tested groups.

### P3 — polish/maintainability

1. Resolve the PHP 8.2 framework deprecation.
2. Complete full-page accessibility, empty/error/retry, dark-mode, and responsive browser verification.
3. Add real GPS/driver integration only when an authoritative coordinate source exists; do not restore demo tracking.

## 11. Files likely requiring changes

No file was modified during this report pass. Likely repair targets are:

### Finance route defect

- `app/Config/FinanceApiSubModuleRoutes.php`
- `app/Config/FinanceRoutes.php` for regression comparison
- `API/V1/finance/*ApiController.php` only if any controller contract mismatch appears after the namespace fix

### Deployment authentication

- `app/Config/InventoryModule.php`
- `app/Config/Procurement.php`
- environment/deployment configuration that supplies the production authentication mode

### Procurement item mapping and inbound replay

- `app/Models/Inventory/InventoryLogisticsModel.php`
- `app/Models/Procurement/ProcurementItemReferenceModel.php`
- Procurement PO/item create/edit services and views
- integration consumer registry/consumer classes if the event payload lacks an authoritative item reference

### Integration operations

- `app/Commands/IntegrationsConsume.php`
- `app/Services/Integration/IntegrationConsumerWorker.php`
- `app/Services/Integration/IntegrationRuntimeStore.php`
- scheduler/service configuration outside the repository

### Warehouse/storage configuration

- Data/configuration first; avoid code changes until readiness/rule/template workflows are executed.
- If defects are reproduced: `InventoryWarehouseSetupModel.php`, `InventoryStorageProfileModel.php`, their API controllers, and their Inventory views.

### Test maintenance

- `tests/inventory/inbound_putaway/run_static_validation.php`
- add a new disposable-database tracked receiving/putaway harness rather than weakening assertions

### UI token migration

- `app/Views/Inventory/Pages/Tracking/batches.php`
- `app/Views/Inventory/Pages/Tracking/barcode-labels.php`
- `app/Views/Inventory/Pages/Tracking/serial-numbers.php`
- `app/Views/Inventory/Pages/Tracking/rfid-tags.php`
- `app/Views/Inventory/Pages/StockControl/stock-adjustment.php`
- `app/Views/Inventory/Pages/StockControl/physical-stock-count.php`
- `app/Views/Inventory/Pages/PlanningReorder/reorder-rules.php`

### Database hardening

- A new additive, prechecked Inventory migration package for foreign keys/indexes; do not edit historical migrations in place.

## 12. Regression checklist

Run this checklist after each repair package:

### Startup and scope

- [ ] PHP 7.4.33 lint passes for every changed PHP file.
- [ ] PHP 8.2 lint also passes without new warnings.
- [ ] `php spark routes` lists the intended handler namespaces.
- [ ] Inventory, Procurement, and Finance health/database probes return JSON success.
- [ ] Unauthenticated requests fail closed when development mode is disabled.
- [ ] Brand/branch/permission and foreign-ID tests return controlled 400/403/404 responses.

### Warehouse and storage

- [ ] Every active warehouse has one inbound and one separate outbound default stage.
- [ ] Saving a warehouse preserves valid defaults and safely recreates missing defaults.
- [ ] System-managed stages cannot be structurally converted or offered as final putaway bins.
- [ ] Cross-warehouse/brand parents are rejected.
- [ ] Occupied locations cannot be deactivated or converted unsafely.
- [ ] Provisional rules are not enforced; confirmed precedence is company → category → template → family → item/override as designed.
- [ ] Coverage and conflict totals match direct SQL.
- [ ] Item rules are compared against assigned Location Template capabilities.

### Inbound and putaway

- [ ] PO lines map to authoritative expected lines using explicit source IDs.
- [ ] Manual receipt requires an authorised reason and unique Item Master lines.
- [ ] Partial receipt and idempotent retry do not over-receive.
- [ ] Accepted + quarantine + damaged + rejected equals physically received.
- [ ] Internal lot is generated for batch/expiry items; supplier lot remains optional.
- [ ] Expiry is required when configured.
- [ ] Exactly one unique serial is persisted per serial-controlled unit.
- [ ] Putaway supports manual/suggested destinations, splits, partial/final confirmation, and retry.
- [ ] Capacity, rule/template, batch/serial separation, warehouse, branch, and brand guards reject invalid allocations.
- [ ] Voucher, voucher item, ledger, balance, received-unit, batch, and serial dimensions reconcile.
- [ ] Inbound cannot complete while required receipt, exception, or putaway work remains.

### Outbound

- [ ] Draft demand does not auto-approve.
- [ ] Purpose controls item eligibility and destination rules.
- [ ] Partial/full release cannot exceed approved/remaining quantity.
- [ ] Concurrent releases cannot over-reserve the same stock.
- [ ] Pick ≤ reserved, pack ≤ picked, issue ≤ packed/released.
- [ ] Duplicate stock-out is idempotent.
- [ ] Outbound default staging, gate pass, transit, POD, partial delivery, exception, return, restock/quarantine, and closure state transitions reconcile.

### Cross-module integration

- [ ] New Procurement PO event creates exactly one Inventory inbound.
- [ ] Receipt updates exactly one Procurement PO status trail.
- [ ] Integration worker inspection is clean before write mode.
- [ ] Retries do not duplicate target records.
- [ ] Dead-letter and replay behavior is auditable.
- [ ] Finance resource routes resolve under `Api\V1\finance`.
- [ ] Item-account mappings exist before Inventory financial events are enabled.
- [ ] Three-way match and payment writeback are verified with versioned IDs and idempotency keys.

### UI

- [ ] No console errors or failed network calls on every changed page.
- [ ] Loading, empty, no-results, error/retry, and permission-denied states work.
- [ ] Drawers/modals close by action, Escape, and backdrop as intended.
- [ ] Light/dark themes use tokens; no new hardcoded colors.
- [ ] No body-level horizontal overflow at desktop or 390px mobile width.
- [ ] Long tables scroll inside controlled wrappers.
- [ ] No fake data, fake pagination, demo KPIs, or local-only success behavior.

## 13. Evidence sources and execution boundary

### Retained evidence used

- `writable/procurement_inventory_putaway_uat_20260731_161553/uat-results.json`
- `writable/procurement_inventory_putaway_uat_20260731_161553/REPORT.md`
- `writable/inventory_warehouse_putaway_20260731_115645/service_validation_results.json`
- `writable/inventory_warehouse_putaway_20260731_115645/PUTAWAY_TEST_RESULTS.md`
- `writable/inventory_warehouse_putaway_20260731_115645/BROWSER_VALIDATION.md`
- `writable/inventory_warehouse_putaway_20260731_115645/DATABASE_RECONCILIATION.md`
- `writable/inventory_request_workflow_extended_test_INV-E2E-EXT-20260730-ea122aaa/SUITE_RESULTS.json`
- `writable/inventory_request_workflow_regression_20260730/RESULTS.json`
- `writable/inventory_defect_fix_regression_20260730/REGRESSION_RESULTS.json`
- `docs/INVENTORY_PROCUREMENT_FINANCE_WORKFLOW_AUDIT_2026-07-31.md`

### Actually executed during this consolidation

- Read-only MySQL schema, count, integrity, mapping, subscription, and backlog queries.
- HTTP GET probes for Inventory health/page/workspaces, Procurement database probe, Finance health, and Finance resource endpoints.
- PHP 8.2 lint across 53 Inventory-related PHP files.
- Current inbound static regression suite, which returned 19/21 and exposed two stale assertions.
- Static searches for route namespaces, PHP 8-only constructs, UI hex literals, development-mode fallbacks, worker implementation, and current workflow code.

### Only statically reviewed or accepted from retained evidence

- Full warehouse/storage/inbound/outbound source state machines.
- The current internal lot/serial/handling-unit implementation.
- Manufacturing callback authentication and integration boundaries.
- Previous browser screenshots, clone UAT, concurrency scenario, and cleanup results.

### Could not be tested in this pass

- Runtime behavior under PHP 7.4.33.
- Production authentication and real permission roles.
- Full all-page browser and API matrix.
- Live batch/serial/expiry receipt through final putaway.
- New Procurement PO through worker-driven Inventory inbound and Finance posting.
- Scheduled worker operation and historical message replay.
- Full three-way match, payment, return/replacement, and financial writeback cycle.

### Information or setup needed to finish blocked tests

- A PHP 7.4.33 CLI/web runtime with required extensions.
- Production-like test users for Inventory Admin, Warehouse Operator, Receiver, Picker/Packer, approver, and denied-access roles.
- Approved test brand/branches and disposable database clones.
- Approved Procurement item-to-Inventory mapping fixtures.
- Approved Finance ledger/item-account mapping fixtures.
- Worker environment values for write enablement, message boundary, retry policy, and scheduler/service ownership.
- Representative batch-, expiry-, and serial-controlled items and verified warehouse rules/templates.

---

**Final conclusion:** Inventory stock authority and core warehouse movement controls are currently consistent, and substantial isolated workflow evidence passes. The next repair package should focus on Procurement item mapping, Finance route namespaces, and operational integration consumption before adding more workflow surface area.
