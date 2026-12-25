# Inventory Project Guide

This file explains the Inventory and Warehouse module in this ERP as it exists on this machine.

It covers:

- where the files live
- how a user works through the screens
- every live page route and JSON API
- databases and tables
- roles, stock rules, and related modules

Written from live code and from a live `SHOW TABLES` / column read of the local MySQL databases on 23 December 2026.

Operator walkthroughs also exist in `docs/inventory/user-guide/`.

---

## 1. What this project is

The workspace root is:

```text
c:\Program Files\Ampps\www
```

This is a CodeIgniter 4 ERP. Inventory is one module inside that app. It is the warehouse system for one company brand and branch:

- item catalogue
- warehouses and locations
- receiving (Inwards)
- issuing (Outwards)
- stock balances, ledger, and audits
- requests and supply planning
- challans, gate passes, and returns
- damage and recovery
- barcodes and labels
- reports

Inventory does not create the company or the login. Factor owns identity, brands, and branches. Inventory owns warehouse stock.

### How to open it

After Factor login:

| What | URL |
|---|---|
| Module home | `/inventory` or `/inventory?page=dashboard` |
| One screen | `/inventory?page={pageKey}` |
| AJAX HTML partial | `/inventory/page/{pageKey}` |
| JSON APIs | `/api/v1/inventory/...` |
| CSS / JS | `/Inventory_Assets/css/...` and `/Inventory_Assets/js/...` |

Local Ampps URL is typically `http://localhost/inventory` if the site is served from `www`.

---

## 2. Folder structure

Inventory code is split across several folders. Ignore copies under `writable\package_stage`, `writable\backup`, and similar snapshot folders. Those are not the live app.

```text
c:\Program Files\Ampps\www\
│
├── app\                                  CodeIgniter application
│   ├── Config\
│   │   ├── Routes.php                    loads Inventory_Routes.php
│   │   ├── Autoload.php                  maps Api\ to ROOTPATH/API/
│   │   ├── Inventory_Routes.php          all Inventory page + API routes
│   │   ├── Inventory_Database.php        inventory_db connection
│   │   ├── Inventory_Storage.php         upload / file root
│   │   ├── InventoryModule.php           development-mode flags
│   │   ├── Database.php                  default Factor DB (factor_db2)
│   │   └── ERP_Database.php              erp_db connection
│   │
│   ├── Controllers\Inventory\
│   │   ├── InventoryBaseController.php   login, brand/branch, permissions, page map
│   │   └── InventoryController.php       shell, AJAX page loader, logistics URL redirects
│   │
│   ├── Models\Inventory\                 36 models; warehouse data lives here
│   ├── Services\Inventory\               grants, roles, storage, logistics access
│   └── Views\Inventory\
│       ├── index.php                     sidebar shell
│       └── Pages\                        dashboard, masters, inwards, outwards, ...
│
├── API\V1\Inventory\                     30 JSON API controllers
│
├── Inventory_Assets\
│   ├── css\                              module styles
│   └── js\                               inventory.js shell + page scripts
│
├── Inventory\                            module toolkit (not the CI app itself)
│   ├── DB\patches\                       schema patches
│   ├── DB\initial_data\                  local import notes
│   ├── DB\backups\                       old schema snapshot
│   ├── CLI\                              validation / E2E scripts
│   └── factor_db2 (3) (2).sql            Factor dump sitting in this folder
│
├── database\                             shared SQL, including inventory patches
│   ├── inventory_logistics_handover_20261125.sql
│   ├── inventory_logistics_handover_fix_20261125.sql
│   ├── inventory_logistics_challan_gate_20261126.sql
│   ├── inventory_warehouse_putaway_v1\
│   ├── inventory_inbound_expected_lines_putaway_v1\
│   ├── inventory_erp_identity_alignment_v1\
│   └── migrations\                       identity / branch migrations
│
├── docs\inventory\
│   ├── INVENTORY_PROJECT.md              this file
│   └── user-guide\                       operator guides 00–16
│
├── files\users\{factor_user_id}\inventory\   uploaded POD, photos, documents
├── writable\                             CI logs, cache, test overrides
└── system\                               CodeIgniter framework
```

### 2.1 Page controllers

| File | Job |
|---|---|
| `app\Controllers\Inventory\InventoryController.php` | Renders the shell. `page($key)` returns one HTML fragment. Logistics pretty URLs redirect to `?page=...`. |
| `app\Controllers\Inventory\InventoryBaseController.php` | Auth, context, allowed pages, aliases, view map, permission checks, partial render. |

### 2.2 Models (`app\Models\Inventory\`)

| File | Job |
|---|---|
| `InventoryBaseModel.php` | Shared DB helper and canonical table-name map |
| `InventoryAccessModel.php` | Roles, profile, company/branch context |
| `InventoryEmployeeModel.php` | User Directory rows and role ticks |
| `InventoryMastersModel.php` | Categories, units, items, warehouses, locations, opening stock, import |
| `InventoryItemMasterModel.php` / `InventoryItemMastersV2Model.php` | Item master helpers |
| `InventoryItemMasterSchema.php` / `InventoryItemMasterPolicy.php` | Item schema checks and save rules |
| `InventoryWarehouseSetupModel.php` | Warehouse + location workspace |
| `InventoryWarehouseMastersV2Model.php` | Older warehouse V2 model |
| `InventoryWarehousePutawayModel.php` | Putaway / locator foundation |
| `InventoryWarehouseSystemLocationService.php` | Receiving and outbound staging locations |
| `InventoryStorageProfileModel.php` | Storage profile leftovers |
| `InventoryFoundationModel.php` | Phase-1 foundation checks |
| `InventoryIdentifierModel.php` | Barcode / QR registry |
| `InventoryTrackingModel.php` | Legacy batches / serials / RFID |
| `InventoryInwardsModel.php` | Receiving queue |
| `InventoryOutwardsModel.php` | Picking / issue queue |
| `InventoryStockControlModel.php` | Balances, ledger, direct vouchers, transfers, adjustments |
| `InventoryStockAuditModel.php` | Count sessions |
| `InventoryStockPostingService.php` | Stock posting helper |
| `InventoryRequestsModel.php` | Request center |
| `InventoryRequestSupplyPlanningModel.php` | Supply plan / BOM explosion for a request |
| `InventoryBomModel.php` | Production BOM |
| `InventoryPackagingBomModel.php` | Packaging BOM |
| `InventoryPlanningModel.php` | Low stock, reorder, purchase suggestions |
| `InventoryReportsModel.php` | Reports |
| `InventoryDashboardModel.php` | Dashboard KPIs |
| `InventoryLogisticsModel.php` | Older logistics helpers |
| `InventoryLogisticsDocumentModel.php` | Challans, gate passes, returns |
| `InventoryLogisticsHandoverModel.php` | Handover register |
| `InventoryDamageRecoveryModel.php` | Damage cases |
| `InventoryNotificationsModel.php` | In-app notifications |
| `InventorySettingsModel.php` | Settings, numbering, valuation, approvals |
| `InventoryManufacturingIntegrationModel.php` | Optional manufacturing handoff |
| `InventoryWorkflowPolicy.php` | Workflow policy helper |

### 2.3 Services (`app\Services\Inventory\`)

| File | Job |
|---|---|
| `InventoryModuleGrantService.php` | Asks Factor whether this user may open Inventory for a brand/branch |
| `InventoryEmployeeAccessService.php` | Link Factor users, write module access, store local roles |
| `InventoryOperationalRoleCatalog.php` | The ten assignable roles and their permission sets |
| `InventoryLogisticsAccess.php` | Logistics-only / gate-only API allow-lists |
| `InventoryStorageService.php` | Builds `users/{id}/inventory/...` paths |
| `InventoryFactorVisualService.php` | Company logo and user photo from Factor |
| `InventoryItemImportTemplate.php` | Item import template |
| `InventoryAccessDeniedException.php` | Access-denied exception |

### 2.4 Views (`app\Views\Inventory\`)

Shell:

- `index.php`

Pages:

```text
Pages/dashboard.php
Pages/coming-soon.php
Pages/Identifiers/codes-labels.php
Pages/Masters/item-masters.php
Pages/Masters/categories.php
Pages/Masters/units.php
Pages/Masters/items.php
Pages/Masters/item-import.php
Pages/Masters/opening-stock.php
Pages/Masters/warehouse-setup.php
Pages/Masters/warehouses.php
Pages/Masters/locations.php
Pages/Masters/attributes.php
Pages/Masters/item-templates.php
Pages/Masters/product-families.php
Pages/Masters/storage-profiles.php
Pages/Masters/_master-page.php
Pages/Masters/_config-workspace-styles.php
Pages/Masters/Bom/bom-masters.php
Pages/Masters/Bom/production_bom.php
Pages/Masters/Bom/packaging_bom.php
Pages/Inwards/inwards.php
Pages/Inwards/partials/manager.php
Pages/Inwards/partials/employee.php
Pages/Inwards/partials/execution.php
Pages/Outwards/outwards.php
Pages/Outwards/partials/manager.php
Pages/Outwards/partials/employee.php
Pages/Outwards/partials/execution.php
Pages/StockControl/stock-control.php
Pages/StockControl/stock-in.php
Pages/StockControl/stock-out.php
Pages/StockControl/warehouse-stock.php
Pages/StockControl/stock-ledger.php
Pages/StockControl/stock-audit.php
Pages/StockControl/stock-transfer.php
Pages/StockControl/stock-adjustment.php
Pages/StockControl/physical-stock-count.php
Pages/StockControl/_stock-movement-workspace.php
Pages/PlanningReorder/low-stock.php
Pages/PlanningReorder/no-movement.php
Pages/PlanningReorder/reorder-rules.php
Pages/PlanningReorder/purchase-suggestions.php
Pages/Requests/requests.php
Pages/Requests/pages/new_request.php
Pages/Requests/pages/my_requests.php
Pages/Requests/pages/incoming_requests.php
Pages/Requests/pages/fulfillment.php
Pages/Requests/pages/completed.php
Pages/Requests/pages/request_detail.php
Pages/Requests/pages/bom_planner.php
Pages/Production/boms.php
Pages/Logistics/overview.php
Pages/Logistics/challans.php
Pages/Logistics/challan-new.php
Pages/Logistics/challan-detail.php
Pages/Logistics/passes.php
Pages/Logistics/pass-detail.php
Pages/Logistics/returns.php
Pages/Logistics/return-detail.php
Pages/Logistics/handovers.php
Pages/Logistics/handover-new.php
Pages/Logistics/handover-detail.php
Pages/Logistics/deliveries.php
Pages/Logistics/delivery-new.php
Pages/Logistics/delivery-detail.php
Pages/Logistics/custody.php
Pages/Logistics/custody-detail.php
Pages/Logistics/history.php
Pages/Logistics/history-detail.php
Pages/Logistics/live-tracking.php
Pages/Logistics/logistics.php
Pages/Logistics/gate-pass.php
Pages/Logistics/proof-of-delivery.php
Pages/Logistics/inbound-deliveries.php
Pages/Logistics/outbound-dispatch.php
Pages/Logistics/purchase-returns.php
Pages/Logistics/partials/*.php
Pages/DamageRecovery/workspace.php
Pages/DamageRecovery/partials/manager.php
Pages/DamageRecovery/partials/operator.php
Pages/Reports/stock-summary.php
Pages/Reports/stock-ledger-report.php
Pages/Reports/warehouse-stock-report.php
Pages/Reports/item-movement.php
Pages/Reports/low-stock-report.php
Pages/Reports/valuation-report.php
Pages/Reports/transfer-report.php
Pages/Reports/adjustment-report.php
Pages/Settings/workspace.php
Pages/Settings/simple-settings.php
Pages/Settings/inventory-settings.php
Pages/Settings/numbering-rules.php
Pages/Settings/approval-rules.php
Pages/Settings/valuation-method.php
Pages/Settings/employees.php
Pages/Settings/roles-permissions.php
Pages/Settings/my-profile.php
Pages/Settings/appearance.php
Pages/Settings/company-branches.php
Pages/Tracking/item-locator.php
Pages/Tracking/scan-lookup.php
Pages/Tracking/serial-numbers.php
Pages/Tracking/rfid-tags.php
Pages/Tracking/barcode-labels.php
Pages/Tracking/batches.php
Pages/Tracking/expiry-warranty.php
```

Some Tracking and older Logistics views still sit on disk. Live bookmarks are redirected by `inventoryPageAliases`.

### 2.5 API controllers (`API\V1\Inventory\`)

| File | Routed? | Job |
|---|---|---|
| `InventoryApiController.php` | Yes | Health and bootstrap |
| `InventoryDashboardApiController.php` | Yes | Dashboard overview |
| `InventoryNotificationsApiController.php` | Yes | Notifications |
| `InventoryIdentifierApiController.php` | Yes | Codes and labels |
| `InventorySettingsApiController.php` | Yes | Settings |
| `InventoryEmployeesApiController.php` | Yes | User Directory |
| `InventoryAccessApiController.php` | Yes | Roles, profile, branch switch |
| `InventoryMastersApiController.php` | Yes | Categories, units, items, opening stock, import |
| `InventoryWarehouseSetupApiController.php` | Yes | Warehouse setup |
| `InventoryWarehousePutawayApiController.php` | Yes | Putaway / locator APIs |
| `InventoryBomApiController.php` | Yes | Production BOM |
| `InventoryPackagingBomApiController.php` | Yes | Packaging BOM |
| `InventoryStockControlApiController.php` | Yes | Stock vouchers, balances, audit |
| `InventoryPlanningApiController.php` | Yes | Planning and reorder |
| `InventoryReportsApiController.php` | Yes | Reports |
| `InventoryInwardsApiController.php` | Yes | Inwards V2 |
| `InventoryOutwardsApiController.php` | Yes | Outwards V2 |
| `InventoryDamageRecoveryApiController.php` | Yes | Damage and recovery |
| `InventoryRequestsApiController.php` | Yes | Requests |
| `InventoryLogisticsDocumentApiController.php` | Yes | Challans, passes, returns |
| `InventoryLogisticsHandoverApiController.php` | Yes | Handover API |
| `InventoryManufacturingIntegrationApiController.php` | Yes | Manufacturing settings (disabled by default) |
| `InventoryManufacturingCallbackApiController.php` | Yes | Manufacturing callback |
| `InventoryFoundationApiController.php` | No live route | Older foundation API |
| `InventoryItemMastersV2ApiController.php` | No live route | Older item-masters V2 API |
| `InventoryWarehouseMastersV2ApiController.php` | No live route | Older warehouse V2 API |
| `InventoryStorageProfileApiController.php` | No live route | Retired storage-profile API |
| `InventoryTrackingApiController.php` | No live route | Retired tracking API; use identifiers |
| `InventoryLogisticsApiController.php` | No live route | Older logistics API |
| `InventoryPublicItemsApiController.php` | No live route | Public item exposure |

### 2.6 Frontend assets (`Inventory_Assets\`)

CSS:

```text
inventory.css
inventory-accent-themes.css
inventory-content-premium.css
inventory-enterprise-ui.css
inventory-premium.css
inventory-priority-pages.css
inventory-priority-pages-v2.css
inventory-settings-workspace.css
inventory-stockpro-r1.css
inventory-stockpro-r2.css
inventory-workspace-v2.css
inwards-v2.css
outwards-v2.css
item-masters-v2.css
item-masters-premium.css
item-lookup.css
item-details-premium.css
warehouse-masters-v2.css
warehouse-masters-premium.css
masters-selected-operations.css
storage-profiles.css
bom-masters.css
bom-masters-refined.css
bom-masters-premium.css
codes-labels.css
damage-recovery.css
logistics.css
requests-v2.css
requests-new.css
requests-operations.css
```

JS:

```text
inventory.js                 shell, page loader, CSRF fetch, notifications
codes-labels.js
item-lookup.js
item-masters-v2.js
warehouse-masters-v2.js
storage-profiles.js
packaging-bom-v1.js
inwards-v2.js
inwards-labels.js
outwards-v2.js
damage-recovery.js
requests-v2/main.js
logistics-common.js
logistics-overview.js
logistics-challans.js
logistics-challan-form.js
logistics-challan-detail.js
logistics-passes.js
logistics-pass-detail.js
logistics-returns.js
logistics-return-detail.js
logistics-pending.js
logistics-handover.js
logistics-handovers.js
logistics-handover-form.js
logistics-handover-detail.js
xlsx.full.min.js
```

Some V2 JS files still exist. The live Item Masters and Warehouse Masters screens use the routed `masters/*` and `warehouse-setup/*` APIs.

### 2.7 Other live workspace folders (the rest of the ERP)

These sit beside Inventory. Inventory talks to some of them; it does not contain them.

```text
API/                     JSON APIs for all modules
app/                     all module PHP
HRMS_Assets/             HRMS CSS/JS
ERP_Assets/
SALES_Assets/
ProcurementAssets/
finance_assest/
AssetManagementAssets/
TrackingAssets/
Shared_Assets/
docs/                    documentation
database/                SQL
files/                   user uploads
writable/                runtime cache and logs
```

---

## 3. How a click travels

```text
User signs in through Factor
        |
        v
GET /inventory
        |
        v
InventoryController::index()
  - Security_Controller requires a logged-in user
  - InventoryBaseController builds brand/branch context
  - InventoryModuleGrantService asks Factor for module access
  - roles come from Factor access level + local Inventory roles
        |
        v
app/Views/Inventory/index.php   (sidebar shell)
        |
        v
inventory.js loads GET /inventory/page/{key}
        |
        v
HTML fragment from app/Views/Inventory/Pages/...
        |
        v
Page JS calls /api/v1/inventory/...
        |
        v
API/V1/Inventory/* controller
        |
        v
app/Models/Inventory/* 
        |
        +--> inventory_db   warehouse data
        +--> erp_db         request headers / lines / events
        +--> Factor API     users, brands, branches, module grants
```

Routes are loaded from:

```php
// app/Config/Routes.php
if (is_file(APPPATH . 'Config/Inventory_Routes.php')) {
    require APPPATH . 'Config/Inventory_Routes.php';
}
```

`app\Config\Autoload.php` maps namespace `Api` to `API/`. That is why API controllers are not under `app\Controllers`.

All mutating browser calls go through `fetch`. `inventory.js` injects the CSRF token.

API calls send the Factor user, brand, and branch. The server checks that the user id matches the signed-in session.

---

## 4. User flow, in depth

This section is written as a person using the screens, not as a developer reading code.

### 4.1 Sign in and land

1. The person signs in on the main Factor site.
2. They open Inventory.
3. Inventory checks:
   - they are logged in
   - Factor granted `inventory` for the current brand and branch
   - local Inventory roles on `inventory_employees` / `inventory_employee_roles` when a directory row exists
4. If access is missing, Inventory does not open.
5. Special landings:
   - logistics-only user → Challans
   - gate-only user → Gate Verification
   - recovery-only user → Damage & Recovery
   - no dashboard permission → the first page that role can open
6. Brand and branch come from Factor. Switch branch from Settings → Company when the person is allowed into more than one context.

### 4.2 What the sidebar shows

Visible menus, when the role allows them:

1. Dashboard
2. Setup / Masters
   - Item Masters
   - Warehouse Masters
   - BOM Masters
3. Codes & Labels
4. Inwards
5. Stock Control
   - Overview
   - Stock In
   - Stock Out
   - Current Stock
   - Stock Ledger
   - Stock Audit
6. Planning / Reorder
   - Low Stock
   - No Movement
   - Reorder Rules
   - Purchase Suggestions
7. Requests
8. Outwards
9. Logistics
   - Overview
   - Challans
   - Gate Passes / Gate Verification
   - Returns
10. Damage & Recovery
11. Reports
12. Users & Access
13. Settings, or My Profile for restricted roles

If a menu is missing, that role does not have the permission. An Inventory Admin assigns roles under Users & Access.

### 4.3 First-time setup

Do this before daily warehouse work.

**Admin**

1. Open Users & Access → User Directory.
2. Add each warehouse person. Link an existing Factor account. Tick one clear role.
3. Open Settings → Numbering, Approvals, and Valuation if the defaults are not enough.

**Admin or Warehouse Manager**

1. Item Masters → Categories. Create at least one category.
2. Item Masters → Units. Create at least one unit.
3. Item Masters → Items. Create items, or import them.
4. Warehouse Masters → add a warehouse for the Factor branch.
5. The warehouse is operational only after receiving staging and outbound staging exist. Those staging locations are created by the system.
6. Add Floor / Zone / Rack / Shelf / Bin / Pallet locations. People put stock in those, not in staging.
7. Opening stock: Opening Stock page, or Stock In with reason Opening Stock. Import can also carry an opening quantity.
8. Optional: BOM Masters for manufactured items. Codes & Labels for barcodes. Reorder Rules before trusting Low Stock suggestions.

BOM save and code assignment do not move stock.

### 4.4 Two ways stock moves

Keep these apart. Mixing them is the usual cause of double quantities.

1. **Queues.** Inwards and Outwards. An operator records the work. A manager confirms.
   - Stock increases on **Confirm Receipt & Post Stock**.
   - Stock decreases on an internal **Confirm Approved Issue**, or on a gate exit for an external issue.
   - Picking reserves stock. It does not deduct on-hand yet.
   - Preparing a challan does not move stock.
2. **Direct vouchers.** Stock In and Stock Out post as soon as Post is clicked. Use them for opening quantities or a manager-approved manual movement that is not going through a queue.

Rule on Current Stock:

```text
On-hand − Reserved = Available
```

### 4.5 Requester flow

The Requester role can only use Requests.

1. Open Requests → New Request.
2. Add items. Out-of-stock items are allowed; availability is indicative.
3. Set required date, purpose/notes. Notes are required.
4. Submit.
5. Watch My Requests. The requester cannot approve their own demand.

Purchase Request and Purchase Return Request go to Procurement on submit. They do not wait in the warehouse approval queue.

### 4.6 Request approval and fulfillment

Warehouse Manager or Admin:

1. Open Incoming Requests.
2. Review. Approve or reject.
3. Approval does not issue stock. It only allows picking.
4. Generate a supply plan if needed: reserve available stock, send manufacturing requirement, or send component shortages to Procurement.
5. Create / open the Outward from the approved request.
6. After the outward is confirmed (or the gate exit is confirmed), fulfillment moves.
7. Close the request when the issue is done.

Do not Stock Out the same items and also confirm an outward for the same request.

### 4.7 Inwards — receiving goods

This is the checked-receipt path. It is not Stock In.

**Manager**

1. New Expected Receipt. Choose warehouse, reference, and 1–50 stockable lines.
2. Receipt number looks like `INW-######`. Status is Draft. Work state is Available.
3. Optionally assign an employee, or release to the queue.
4. Stock has not moved yet.

**Operator**

1. Available Tasks → Claim & Start Receiving.
2. Enter accepted and rejected quantities. Accepted + rejected cannot exceed expected.
3. Accepted goods go to a stock-holding location, not quarantine / QC-hold / staging.
4. Rejected goods need a reason and a quarantine or QC-hold location. Confirm physical placement. Rejected quantity never becomes available stock.
5. Submit for Manager Review.

**Manager review**

1. Approve Receiving, or Return for Correction with a note.
2. Confirm Receipt & Post Stock. Only the newly accepted quantity is posted.
3. The receipt stays open until expected quantity is fully accepted or rejected.

Rejected-goods disposition can be Hold, Return to Supplier, or Dispose. Those paths do not put rejected goods back into available stock.

### 4.8 Outwards — issuing goods

Stage bar: Prepare → Pick Goods → Manager Review → Confirm Issue.

**Start**

- From an approved request, or
- Manager creates a manual outward draft.

**Operator**

1. Claim & Start Picking.
2. Pick from pickable stock-holding locations.
3. Held quantity reserves stock. Available drops. On-hand does not drop yet.
4. Submit for Manager Review.

**Manager**

1. Approve Picking and choose release type:
   - Internal issue — goods stay on premises
   - External movement — Challan & Gate Pass required
2. Internal: Confirm Approved Issue. That posts the stock-out.
3. External: Hand over in Logistics. Do not confirm an internal issue for goods that are leaving.

Stopping after Approve Picking leaves goods reserved and still on hand. Finish the confirm, finish the gate exit, or return the task so the reservation can be released.

### 4.9 Logistics — goods leaving the premises

Challans document the goods. Gate passes authorize them to leave. Stock moves only when the exit is confirmed.

**Logistics Coordinator**

1. Start from an approved outward released as external.
2. Create challan and gate pass. Stock is unchanged.
3. Coordinator cannot approve the pass or confirm exit.

**Manager / Admin**

1. Approve the challan / pass.
2. Can also cover the gate if needed.

**Gate Verifier**

1. Open Gate Verification.
2. Only an approved pass can be exited.
3. Confirm person, vehicle if any, and quantities.
4. That confirmation posts the stock once.

**Returns**

1. Coordinator records a good-quantity return. Recording does not make stock available.
2. Manager accepts the return. Then quantity can become stock again.
3. Damaged or missing return quantity belongs in damage handling, not as a good return.

Do not also Stock Out the same outward after the gate has confirmed.

**Local database note:** the live local `inventory_db` currently has no `inventory_logistics_*` tables. The screens and APIs exist in code. Logistics will fail until the logistics SQL patches are applied. See section 8.4.

### 4.10 Stock Control day-to-day

| Screen | What the user does |
|---|---|
| Overview | Read stock health and recent movement |
| Stock In | Post a receipt voucher immediately |
| Stock Out | Post an issue voucher immediately |
| Current Stock | Read on-hand / reserved / available |
| Stock Ledger | Read every movement |
| Stock Audit | Open count → count lines → submit → manager post |

Stock Audit is the live count. Physical Stock Count is the older screen and is not in the sidebar.

Stock Transfer and Stock Adjustment exist by URL and post immediately. They are not sidebar items.

### 4.11 Planning and reorder

Admin and Warehouse Manager:

1. Set Reorder Rules per item and warehouse.
2. Low Stock shows items at or below reorder level.
3. Create Suggestions turns shortages into purchase suggestions. It does not order anything and does not change stock.
4. Send suggestions toward Procurement.
5. No Movement lists slow stock.

The Planner role description talks about planning, but the current permission map does not give Planner the Planning menu. Planning changes stay with the manager.

### 4.12 Damage and recovery

Cases come from Inwards, Outwards, or Stock Audit. Numbers look like `DMG-######`. Unaccepted supplier goods use `REJ-######`.

1. Goods sit in quarantine. Status: Awaiting assessment.
2. Manager authorizes recovery, or sends directly to QC.
3. Recovery Operator claims, repairs, submits. Failed quantity returns to quarantine. No stock becomes available yet.
4. QC Inspector records the QC result.
5. Manager Approve Recovery puts goods back into a usable location, or Confirm write-off posts disposal.

A recovery-only user sees Damage & Recovery and My Profile only.

### 4.13 Codes and labels

Codes & Labels is barcode and QR. RFID is not the live UI path.

A code can point at an item, serial unit, batch, warehouse, or location.

Inwards can assign and print a receiving code, and scan identity while receiving.

Legacy Tracking bookmarks (batches, serials, RFID, item locator, scan lookup) redirect to Item Masters, Warehouse Stock, or Codes & Labels.

### 4.14 Reports

Managers and admins read:

- Stock Summary
- Stock Ledger Report
- Warehouse Stock Report
- Item Movement
- Low Stock Report
- Transfer Report
- Adjustment Report
- Valuation Report (needs valuation permission)

Reports follow the active brand and branch. After a branch switch, run them again.

### 4.15 A normal day, by role

**Requester.** Create a request. Follow My Requests.

**Operator.** Claim Inwards or Outwards. Record quantities. Submit. Use Stock In / Stock Out only when the manager asked for a direct movement. Count on Stock Audit. Do not confirm posting.

**Warehouse Manager.** Keep masters current. Assign work. Approve. Confirm receipt or issue. Post stock audit. Read reports. Send purchase suggestions.

**Logistics Coordinator.** Prepare challan and pass. Record returns. Do not approve or confirm exit.

**Gate Verifier.** Confirm physical exit.

**Recovery Operator.** Repair authorized cases. Do not release or write off.

**QC Inspector.** Record QC on a recovery case.

**Admin.** Everything the manager can do, plus users, roles, numbering, approvals, valuation.

**Viewer.** Read dashboard, stock, and requests.

**Planner.** Read stock and requests. Does not currently open Planning / Reorder.

---

## 5. Roles and permissions

Assignable roles live in `app\Services\Inventory\InventoryOperationalRoleCatalog.php`.

| Role key | Label | Job |
|---|---|---|
| `inventory_admin` | Admin | Full control, settings, users |
| `warehouse_manager` | Warehouse Manager | Masters, planning, approvals, posting |
| `inventory_operator` | Operator | Receive and pick; does not confirm posting |
| `inventory_recovery_operator` | Recovery Operator | Repair work only |
| `inv_qc` | QC Inspector | Inspect / quarantine decisions |
| `inventory_logistics` | Logistics Coordinator | Prepare challans, passes, record returns |
| `inventory_gate_verifier` | Gate Verifier | Confirm physical exit |
| `inventory_planner` | Planner | Read demand; planning screens stay with manager |
| `inventory_viewer` | Viewer | Read dashboard, stock, requests |
| `inventory_requester` | Requester | Create and follow requests |

Older keys still resolve, for example `store_keeper` as Operator and `inventory_manager` as Warehouse Manager.

Permission examples:

- `inventory.dashboard.view`
- `inventory.masters.items.manage`
- `inventory.warehouse_location.manage`
- `inventory.bom_readiness.manage`
- `inventory.identifier.view`
- `inventory.inwards.view` / `inventory.inwards.manage` / `inventory.inwards.confirm`
- `inventory.outwards.view` / `inventory.outwards.manage`
- `inventory.stock.view` / `inventory.stock.stock_in` / `inventory.stock.stock_out` / `inventory.stock.count`
- `inventory.planning.view` / `inventory.planning.manage_rules` / `inventory.planning.send_suggestion`
- `inventory.requests.view` / `inventory.requests.create`
- `inventory.reports.view` / `inventory.reports.valuation`
- `inventory.access_control.manage`
- `inventory.settings.manage`
- `inventory.recovery.repair`
- `inventory.qc.inspect`
- `inventory.*` grants everything

The sidebar hides unauthorized menus. The page partial and the API still enforce the same keys.

---

## 6. Page routes

All HTML page routes are in `app\Config\Inventory_Routes.php`, group `inventory`.

Most of them call `InventoryController::index` and the UI then loads `?page=`.

| Method | Path | Handler |
|---|---|---|
| GET | `/inventory` | `index` |
| GET | `/inventory/` | `index` |
| GET | `/inventory/page/{page}` | `page/$1` |
| GET | `/inventory/dashboard` | `index` |
| GET | `/inventory/requests` | `index` |
| GET | `/inventory/outwards` | `index` |
| GET | `/inventory/inwards` | `index` |
| GET | `/inventory/boms` | `index` |
| GET | `/inventory/item-masters` | `index` |
| GET | `/inventory/codes-labels` | `index` |
| GET | `/inventory/categories` | `index` |
| GET | `/inventory/units` | `index` |
| GET | `/inventory/items` | `index` |
| GET | `/inventory/warehouse-setup` | `warehouseSetupRedirect` |
| GET | `/inventory/warehouses` | `warehouseSetupRedirect` |
| GET | `/inventory/locations` | `warehouseSetupRedirect` |
| GET | `/inventory/opening-stock` | `index` |
| GET | `/inventory/stock-control` | `index` |
| GET | `/inventory/warehouse-stock` | `index` |
| GET | `/inventory/stock-ledger` | `index` |
| GET | `/inventory/stock-in` | `index` |
| GET | `/inventory/stock-out` | `index` |
| GET | `/inventory/stock-transfer` | `index` |
| GET | `/inventory/stock-adjustment` | `index` |
| GET | `/inventory/physical-stock-count` | `index` |
| GET | `/inventory/stock-audit` | `index` |
| GET | `/inventory/low-stock` | `index` |
| GET | `/inventory/no-movement` | `index` |
| GET | `/inventory/reorder-rules` | `index` |
| GET | `/inventory/purchase-suggestions` | `index` |
| GET | `/inventory/item-locator` | `itemLookupRedirect` |
| GET | `/inventory/live-tracking` | `openFromPath` |
| GET | `/inventory/logistics` | `openFromPath` |
| GET | `/inventory/logistics/{section}` | `openFromPath/$1` |
| GET | `/inventory/logistics/{section}/{id}` | `openFromPath/$1/$2` |
| GET | `/inventory/stock-summary` | `index` |
| GET | `/inventory/stock-ledger-report` | `index` |
| GET | `/inventory/warehouse-stock-report` | `index` |
| GET | `/inventory/item-movement-report` | `index` |
| GET | `/inventory/low-stock-report` | `index` |
| GET | `/inventory/valuation-report` | `index` |
| GET | `/inventory/transfer-report` | `index` |
| GET | `/inventory/adjustment-report` | `index` |
| GET | `/inventory/inventory-settings` | `index` |
| GET | `/inventory/numbering-rules` | `index` |
| GET | `/inventory/approval-rules` | `index` |
| GET | `/inventory/valuation-method` | `index` |
| GET | `/inventory/roles-permissions` | `index` |
| GET | `/inventory/my-profile` | `index` |
| GET | `/inventory/company-branches` | `index` |
| GET | `/inventory/employees` | `index` |

Page key → view map is in `InventoryBaseController::$inventoryPageViewMap`.

---

## 7. JSON APIs

Prefix: `/api/v1/inventory`  
Namespace: `Api\V1\Inventory`  
Files: `API\V1\Inventory\`

JSON responses are typically `{ success, message, data }`.

### 7.1 Core

| Method | Path | Controller |
|---|---|---|
| GET | `/health` | `InventoryApiController::health` |
| GET | `/bootstrap` | `InventoryApiController::bootstrap` |
| GET | `/dashboard/overview` | `InventoryDashboardApiController::overview` |
| GET | `/notifications` | `InventoryNotificationsApiController::list` |
| POST | `/notifications/read` | `InventoryNotificationsApiController::markRead` |
| POST | `/notifications/read-all` | `InventoryNotificationsApiController::markAllRead` |

### 7.2 Identifiers / Codes & Labels

| Method | Path | Controller |
|---|---|---|
| GET | `/identifiers/schema-status` | `schemaStatus` |
| GET | `/identifiers/workspace` | `workspace` |
| GET | `/identifiers/registry` | `registry` |
| GET | `/identifiers/targets` | `targets` |
| POST | `/identifiers/generate` | `generate` |
| POST | `/identifiers/save` | `save` |
| POST | `/identifiers/status` | `status` |
| POST | `/identifiers/verify` | `verify` |
| POST | `/identifiers/replace` | `replace` |
| POST | `/identifiers/print` | `printLabel` |
| GET | `/identifiers/events/{id}` | `events` |
| GET | `/identifiers/search` | `search` |
| GET | `/identifiers/resolve` | `resolve` |
| GET | `/identifiers/entity/{type}/{id}` | `entity` |

### 7.3 Settings

| Method | Path |
|---|---|
| GET | `/settings/inventory-settings` |
| POST | `/settings/inventory-settings/save` |
| POST | `/settings/inventory-settings/reset` |
| GET | `/settings/numbering-rules` |
| POST | `/settings/numbering-rules/save` |
| POST | `/settings/numbering-rules/reset` |
| POST | `/settings/numbering-rules/preview` |
| GET | `/settings/valuation-method` |
| POST | `/settings/valuation-method/save` |
| POST | `/settings/valuation-method/reset` |
| GET | `/settings/approval-rules` |
| POST | `/settings/approval-rules/save` |
| POST | `/settings/approval-rules/reset` |
| POST | `/settings/approval-rules/simulate` |

All of these go to `InventorySettingsApiController`.

### 7.4 Employees and access

| Method | Path | Controller |
|---|---|---|
| GET | `/employees` | `InventoryEmployeesApiController::index` |
| POST | `/employees/verify` | `verify` |
| POST | `/employees/grid-sync` | `gridSync` |
| POST | `/employees/store` | `store` |
| POST | `/employees/{id}/link` | `link` |
| POST | `/employees/{id}/access` | `setAccess` |
| GET | `/access/roles-permissions` | `InventoryAccessApiController::rolesPermissions` |
| POST | `/access/roles-permissions/save-role-permissions` | `saveRolePermissions` |
| POST | `/access/roles-permissions/save-user-access` | `saveUserAccess` |
| GET | `/access/context-options` | `contextOptions` |
| POST | `/access/context/switch` | `switchContext` |
| GET | `/access/profile` | `myProfile` |
| POST | `/access/profile/save` | `saveMyProfile` |
| POST | `/access/profile/photo` | `uploadProfilePhoto` |
| GET | `/access/company-branches` | `companyBranches` |
| POST | `/access/company-branches/brand/save` | `saveBrand` |
| POST | `/access/company-branches/branch/save` | `saveBranch` |
| POST | `/access/company-branches/logo` | `uploadCompanyLogo` |

Company name, logo, and membership are managed in Factor. Inventory can switch an authorized branch. It should not treat company edits as its own master data.

### 7.5 Masters

| Method | Path |
|---|---|
| GET | `/masters/bootstrap` |
| GET | `/masters/summary` |
| GET | `/masters/dropdowns` |
| GET | `/masters/categories` |
| POST | `/masters/categories/save` |
| POST | `/masters/categories/toggle` |
| GET | `/masters/units` |
| POST | `/masters/units/save` |
| POST | `/masters/units/toggle` |
| GET | `/masters/items` |
| POST | `/masters/items/save` |
| POST | `/masters/items/toggle` |
| GET | `/masters/items/details/{id}` |
| GET | `/masters/items/uoms/{id}` |
| POST | `/masters/items/uoms/save` |
| GET | `/masters/warehouses` |
| POST | `/masters/warehouses/save` |
| POST | `/masters/warehouses/toggle` |
| GET | `/masters/locations` |
| POST | `/masters/locations/save` |
| POST | `/masters/locations/toggle` |
| GET | `/masters/opening-stock` |
| POST | `/masters/opening-stock/save` |
| GET | `/masters/import-template` |
| POST | `/masters/import/preview` |
| POST | `/masters/import/commit` |
| GET | `/masters/import/maps` |
| POST | `/masters/import/maps/save` |

Controller: `InventoryMastersApiController`.

### 7.6 Warehouse setup and putaway

| Method | Path | Controller |
|---|---|---|
| GET | `/warehouse-setup/workspace` | `InventoryWarehouseSetupApiController` |
| GET | `/warehouse-setup/warehouses/{id}` | same |
| POST | `/warehouse-setup/warehouses/save` | same |
| POST | `/warehouse-setup/warehouses/toggle` | same |
| POST | `/warehouse-setup/locations/save` | same |
| POST | `/warehouse-setup/locations/toggle` | same |
| GET | `/warehouse-putaway/workspace` | `InventoryWarehousePutawayApiController` |
| GET | `/warehouse-putaway/warehouses` | same |
| POST | `/warehouse-putaway/warehouses/save` | same |
| POST | `/warehouse-putaway/warehouses/toggle` | same |
| GET | `/warehouse-putaway/locations` | same |
| POST | `/warehouse-putaway/locations/save` | same |
| POST | `/warehouse-putaway/locations/toggle` | same |
| POST | `/warehouse-putaway/locations/barcode` | same |
| GET | `/warehouse-putaway/item-locator` | same |

The live Warehouse Masters screen uses `warehouse-setup/*`.

### 7.7 BOM

Production BOM — `InventoryBomApiController`:

| Method | Path |
|---|---|
| GET | `/production/boms/schema-status` |
| GET | `/production/boms` |
| GET | `/production/boms/details/{id}` |
| GET | `/production/boms/item/{itemId}` |
| POST | `/production/boms/save` |
| POST | `/production/boms/submit` |
| POST | `/production/boms/return` |
| POST | `/production/boms/approve` |
| POST | `/production/boms/version/create` |
| POST | `/production/boms/clone` |
| POST | `/production/boms/toggle` |

Packaging BOM — `InventoryPackagingBomApiController`. Saving a packaging recipe does not post stock.

| Method | Path |
|---|---|
| GET | `/packaging/boms` |
| GET | `/packaging/boms/details/{id}` |
| POST | `/packaging/boms/save` |
| POST | `/packaging/boms/publish` |
| POST | `/packaging/boms/toggle` |

### 7.8 Stock control

Controller: `InventoryStockControlApiController`.

| Method | Path |
|---|---|
| GET | `/stock-control/bootstrap` |
| GET | `/stock-control/summary` |
| GET | `/stock-control/dropdowns` |
| GET | `/stock-control/warehouse-stock` |
| GET | `/stock-control/stock-ledger` |
| GET | `/stock-control/stock-in` |
| POST | `/stock-control/stock-in/save` |
| GET | `/stock-control/stock-out` |
| POST | `/stock-control/stock-out/save` |
| GET | `/stock-control/stock-transfer` |
| POST | `/stock-control/stock-transfer/save` |
| GET | `/stock-control/stock-adjustment` |
| POST | `/stock-control/stock-adjustment/save` |
| GET | `/stock-control/physical-stock-count` |
| POST | `/stock-control/physical-stock-count/save` |
| GET | `/stock-control/stock-audit` |
| GET | `/stock-control/stock-audit/{id}` |
| POST | `/stock-control/stock-audit/open` |
| POST | `/stock-control/stock-audit/save` |
| POST | `/stock-control/stock-audit/submit` |
| POST | `/stock-control/stock-audit/post` |
| POST | `/stock-control/stock-audit/cancel` |

### 7.9 Planning

Controller: `InventoryPlanningApiController`.

| Method | Path |
|---|---|
| GET | `/planning/bootstrap` |
| GET | `/planning/dropdowns` |
| GET | `/planning/low-stock` |
| GET | `/planning/no-movement` |
| POST | `/planning/low-stock/create-suggestions` |
| GET | `/planning/reorder-rules` |
| POST | `/planning/reorder-rules/save` |
| POST | `/planning/reorder-rules/toggle` |
| GET | `/planning/purchase-suggestions` |
| POST | `/planning/purchase-suggestions/generate` |
| POST | `/planning/purchase-suggestions/update` |
| POST | `/planning/purchase-suggestions/send` |

### 7.10 Reports

Controller: `InventoryReportsApiController`.

| Method | Path |
|---|---|
| GET | `/reports/dropdowns` |
| GET | `/reports/stock-summary` |
| GET | `/reports/stock-ledger-report` |
| GET | `/reports/warehouse-stock-report` |
| GET | `/reports/item-movement-report` |
| GET | `/reports/low-stock-report` |
| GET | `/reports/valuation-report` |
| GET | `/reports/transfer-report` |
| GET | `/reports/adjustment-report` |

### 7.11 Inwards

Controller: `InventoryInwardsApiController`.

| Method | Path |
|---|---|
| GET | `/inwards/overview` |
| GET | `/inwards/show/{id}` |
| POST | `/inwards/create` |
| POST | `/inwards/assign` |
| POST | `/inwards/claim` |
| POST | `/inwards/release` |
| POST | `/inwards/submit` |
| POST | `/inwards/review` |
| POST | `/inwards/record` |
| POST | `/inwards/rejected-goods/add` |
| POST | `/inwards/rejected-goods/update` |
| POST | `/inwards/rejected-goods/remove` |
| POST | `/inwards/rejected-goods/place` |
| POST | `/inwards/rejected-goods/decide` |
| POST | `/inwards/rejected-goods/resolve` |
| POST | `/inwards/assign-receiving-code` |
| POST | `/inwards/print-receiving-label` |
| POST | `/inwards/scan-identity` |
| POST | `/inwards/cancel` |
| POST | `/inwards/confirm` |

### 7.12 Outwards and damage

| Method | Path | Controller |
|---|---|---|
| GET | `/outwards/overview` | `InventoryOutwardsApiController` |
| GET | `/outwards/ready` | same |
| GET | `/outwards/stock` | same |
| GET | `/outwards/show/{id}` | same |
| POST | `/outwards/prepare` | same |
| POST | `/outwards/claim` | same |
| POST | `/outwards/submit` | same |
| POST | `/outwards/review` | same |
| POST | `/outwards/release` | same |
| POST | `/outwards/assign` | same |
| POST | `/outwards/pick` | same |
| POST | `/outwards/damage` | same |
| POST | `/outwards/cancel` | same |
| POST | `/outwards/handover` | same |
| POST | `/outwards/retry-sync` | same |
| GET | `/damage-recovery` | `InventoryDamageRecoveryApiController::index` |
| POST | `/damage-recovery/transition` | `transition` |

### 7.13 Logistics

Handover API — `InventoryLogisticsHandoverApiController`:

| Method | Path |
|---|---|
| GET | `/logistics/handovers` |
| POST | `/logistics/handovers` |
| GET | `/logistics/handovers/ready` |
| GET | `/logistics/handovers/receiver` |
| GET | `/logistics/handovers/outward/{id}` |
| GET | `/logistics/handovers/show/{id}` |
| POST | `/logistics/handovers/confirm` |
| POST | `/logistics/handovers/cancel` |
| POST | `/logistics/handovers/recover` |
| POST | `/logistics/handovers/acknowledge` |

Documents API — `InventoryLogisticsDocumentApiController`:

| Method | Path |
|---|---|
| GET | `/logistics/documents/overview` |
| GET | `/logistics/documents/challans` |
| GET | `/logistics/documents/challans/{id}` |
| POST | `/logistics/documents/challans` |
| POST | `/logistics/documents/challans/generate` |
| POST | `/logistics/documents/challans/approve` |
| POST | `/logistics/documents/challans/cancel` |
| GET | `/logistics/documents/challans/{id}/print` |
| GET | `/logistics/documents/challans/{id}/pdf` |
| GET | `/logistics/documents/passes` |
| GET | `/logistics/documents/passes/{id}` |
| POST | `/logistics/documents/passes` |
| POST | `/logistics/documents/passes/approve` |
| POST | `/logistics/documents/passes/exit` |
| GET | `/logistics/documents/passes/{id}/print` |
| GET | `/logistics/documents/passes/{id}/pdf` |
| GET | `/logistics/documents/returns` |
| GET | `/logistics/documents/returns/{id}` |
| POST | `/logistics/documents/returns` |
| POST | `/logistics/documents/returns/accept` |
| POST | `/logistics/documents/returns/extend` |
| POST | `/logistics/documents/returns/write-off` |
| GET | `/logistics/documents/ready` |
| GET | `/logistics/documents/outward/{id}` |
| GET | `/logistics/documents/receivers` |
| GET | `/logistics/documents/warehouses` |

### 7.14 Requests

Controller: `InventoryRequestsApiController`.

| Method | Path |
|---|---|
| GET | `/requests/bootstrap` |
| GET | `/requests/summary` |
| GET | `/requests/dropdowns` |
| GET | `/requests` |
| GET | `/requests/list` |
| GET | `/requests/show/{id}` |
| GET | `/requests/{id}` |
| POST | `/requests/create` |
| POST | `/requests/from-sales` |
| POST | `/requests/status` |
| POST | `/requests/comment` |
| POST | `/requests/check-stock/{id}` |
| POST | `/requests/reserve-stock/{id}` |
| POST | `/requests/issue-stock/{id}` |
| GET | `/requests/supply-plan/{id}` |
| POST | `/requests/supply-plan/{id}/generate` |
| POST | `/requests/supply-plan/{id}/reserve` |
| POST | `/requests/supply-plan/{id}/manufacturing` |
| POST | `/requests/supply-plan/{id}/procurement` |
| POST | `/requests/supply-plan/{id}/outbound` |

### 7.15 Manufacturing integration

Disabled by default. These are a future boundary.

| Method | Path | Controller |
|---|---|---|
| GET | `/manufacturing-integration/status` | `InventoryManufacturingIntegrationApiController` |
| GET | `/manufacturing-integration/links` | same |
| GET | `/manufacturing-integration/links/{id}` | same |
| POST | `/manufacturing-integration/settings/save` | same |
| POST | `/manufacturing-integration/settings/rotate-key` | same |
| POST | `/manufacturing-integration/reconcile` | same |
| POST | `/manufacturing-integration/callback` | `InventoryManufacturingCallbackApiController::receive` |

---

## 8. Databases

Local MySQL on this machine currently has these databases:

```text
attendance_db
dms_db
erp_db
face_recognition_db
factor_db2
finance_db
hrms_db
inventory_db
karat_db
messaging_db
procurement_db
project_management_db
tracking_db
```

Inventory uses three of them directly.

### 8.1 `inventory_db` — warehouse data

Config: `app\Config\Inventory_Database.php`

| Setting | Env | Default |
|---|---|---|
| Host | `INVENTORY_DB_HOST` | `127.0.0.1` |
| Port | `INVENTORY_DB_PORT` | `3306` |
| Database | `INVENTORY_DB_DATABASE` | `inventory_db` |
| Username | `INVENTORY_DB_USERNAME` | local default in config |
| Password | `INVENTORY_DB_PASSWORD` | local default in config |
| Charset | `INVENTORY_DB_CHARSET` | `utf8mb4` |
| Timezone | `INVENTORY_DB_TIMEZONE` | `+05:30` |

Models connect through `Inventory_Database::connect()` or `Inventory_Database::ci()`.

Passwords are not repeated here. Check the config file or environment if you need to connect.

### 8.2 `erp_db` — request bridge

Inventory request headers, lines, and events live in ERP, not in `inventory_db`.

Live `erp_db` tables:

| Table | What it stores |
|---|---|
| `erp_requests` | Request header: number, type, status, approval, fulfillment, requester, dates |
| `erp_request_items` | Request lines |
| `erp_request_events` | Request timeline / comments events |
| `erp_module_integration_requests` | Cross-module handoff rows, including manufacturing |
| `erp_user_module_access` | ERP-side module access rows |

Dashboard and planning read or write these tables. Supply-plan comments that Inventory owns are in `inventory_request_comments`.

### 8.3 Factor — identity, company, grants

Default CodeIgniter database on this machine: `factor_db2` (`app\Config\Database.php`).

Inventory does not open Factor tables for the access check. `InventoryModuleGrantService` calls the Factor HTTP module-access API with `module_key = inventory`.

Factor tables that matter to Inventory:

| Table | Why Inventory cares |
|---|---|
| `users` | Signed-in person, photo |
| `brands` | Company / brand |
| `branches` | Branch under a brand |
| `access` | Owner access and module list |
| `user_module_access` | Per-user module grant, brand, branch, access level |
| `software_modules` | Module catalogue, including inventory |
| `subscriptions` | Plan / subscription |
| `subscription_plan_settings` | Plan flags |
| `brand_owner_history` | Brand ownership history |

The dump you currently have open, `Inventory\factor_db2 (3) (2).sql`, is a Factor dump, not an Inventory dump. It contains `access`, `brands`, `branches`, `user_module_access`, and related Factor tables. Warehouse stock is not in that file.

A company owner in Factor keeps owner access. Assigning Inventory roles does not remove that.

### 8.4 Live `inventory_db` tables on this machine

Read with `SHOW TABLES FROM inventory_db` on 23 December 2026.

#### Active warehouse tables

**Schema**

| Table | Stores |
|---|---|
| `inventory_schema_migrations` | Applied migration keys |

**Item masters**

| Table | Stores |
|---|---|
| `inventory_categories` | Category tree |
| `inventory_units` | Units of measure |
| `inventory_items` | Item / SKU master |
| `inventory_item_uoms` | Alternate UOMs |
| `inventory_item_import_maps` | Import column maps |
| `inventory_item_import_jobs` | Import runs |
| `inventory_opening_stock` | Opening stock headers |
| `inventory_opening_stock_items` | Opening stock lines |

**BOM**

| Table | Stores |
|---|---|
| `inventory_boms` | Production BOM headers |
| `inventory_bom_versions` | BOM versions |
| `inventory_bom_version_lines` | Component lines |
| `inventory_packaging_boms` | Packaging recipe headers |
| `inventory_packaging_bom_versions` | Packaging versions |
| `inventory_packaging_bom_lines` | Packaging component lines |

**Warehouses**

| Table | Stores |
|---|---|
| `inventory_warehouses` | Warehouses for brand + branch |
| `inventory_warehouse_locations` | Bins, staging, quarantine, QC-hold flags |

**Stock**

| Table | Stores |
|---|---|
| `inventory_stock_balances` | On-hand, reserved, available, value |
| `inventory_stock_ledger` | Immutable movement history |
| `inventory_stock_vouchers` | Stock document headers |
| `inventory_stock_voucher_items` | Stock document lines |
| `inventory_stock_posting_idempotency` | Duplicate-post protection |
| `inventory_batches` | Batch / lot |
| `inventory_serial_numbers` | Serial units |
| `inventory_handling_units` | Handling units / LPNs |
| `inventory_handling_unit_items` | Contents of handling units |
| `inventory_adjustments` | Adjustment headers |
| `inventory_adjustment_items` | Adjustment lines |
| `inventory_transfers` | Transfer headers |
| `inventory_transfer_items` | Transfer lines |
| `inventory_physical_counts` | Older physical count headers |
| `inventory_physical_count_items` | Older physical count lines |
| `inventory_stock_audits` | Live stock audit sessions |
| `inventory_stock_audit_lines` | Audit lines and variances |

**Inwards**

| Table | Stores |
|---|---|
| `inventory_inward_receipts` | Receipt headers and work state |
| `inventory_inward_receipt_lines` | Expected / accepted / rejected qty |
| `inventory_inward_posting_runs` | Posting attempts |
| `inventory_inward_task_events` | Receipt workflow events |
| `inventory_inward_rejected_goods` | Rejected quantity holds |
| `inventory_inward_rejected_events` | Rejected-goods events |
| `inventory_inward_batch_captures` | Batch capture on receipt lines |

**Outwards**

| Table | Stores |
|---|---|
| `inventory_outward_issues` | Issue / pick documents |
| `inventory_outward_issue_lines` | Planned / issued quantities |
| `inventory_outward_pick_allocations` | Pick reservations against balances |
| `inventory_outward_task_events` | Claim / submit / review events |

**Requests, reservations, planning**

| Table | Stores |
|---|---|
| `inventory_reservations` | Reservation headers |
| `inventory_reservation_items` | Reserved quantities |
| `inventory_request_supply_plans` | Supply plan snapshots |
| `inventory_request_supply_plan_lines` | Plan lines |
| `inventory_request_supply_components` | BOM explosion / component readiness |
| `inventory_request_comments` | Inventory comments on requests |
| `inventory_reorder_rules` | Reorder policies |
| `inventory_purchase_suggestions` | Suggested purchase lines |

**Codes**

| Table | Stores |
|---|---|
| `inventory_identifiers` | Canonical barcode / QR registry |
| `inventory_identifier_events` | Print / scan / lifecycle events |
| `inventory_barcode_tags` | Legacy barcode rows |
| `inventory_rfid_tags` | Legacy RFID rows |

**Damage**

| Table | Stores |
|---|---|
| `inventory_damage_cases` | Quarantine / repair / QC cases |
| `inventory_damage_events` | Case actions |

**Access and settings**

| Table | Stores |
|---|---|
| `inventory_employees` | Warehouse people linked to Factor user id |
| `inventory_employee_roles` | Branch role ticks |
| `inventory_settings` | Brand / branch settings JSON |
| `inventory_audit_logs` | Settings and access audit |
| `inventory_numbering_sequences` | Document numbering |
| `inventory_documents` | Uploaded file metadata |
| `inventory_document_links` | File links to business records |
| `inventory_notifications` | In-app notifications |
| `inventory_notification_reads` | Read state |

**Manufacturing handoff**

| Table | Stores |
|---|---|
| `inventory_manufacturing_integration_settings` | Integration toggles |
| `inventory_manufacturing_integration_links` | Handoff links |
| `inventory_manufacturing_callback_inbox` | Inbound manufacturing callbacks |

#### Tables the code expects that are missing on this local `inventory_db`

These names are used by live models and SQL patches, but they were **not** present in `SHOW TABLES` on this machine:

```text
inventory_logistics_movements
inventory_logistics_movement_lines
inventory_logistics_events
inventory_logistics_challans
inventory_logistics_gate_passes
inventory_logistics_returns
inventory_outbound_reservation_allocations
inventory_putaway_tasks
inventory_putaway_task_lines
inventory_putaway_allocations
inventory_putaway_received_unit_links
inventory_item_attributes
inventory_item_governance
inventory_storage_profile_masters
```

Apply the logistics SQL if Challans / Gate Passes / Returns should work:

```text
database\inventory_logistics_handover_20261125.sql
database\inventory_logistics_handover_fix_20261125.sql
database\inventory_logistics_challan_gate_20261126.sql
```

#### Legacy, cleanup, and backup tables still sitting in `inventory_db`

These are not the live warehouse design. They remain from earlier cleanups and stabilisation:

```text
hrms_exit_case_events
hrms_exit_case_reviews
hrms_exit_notice_details
inventory_demo_serial_reconciliation_*_20260805
inventory_family_attribute_values_legacy_20261002
inventory_item_attribute_*_legacy_20261002
inventory_item_governance_legacy_20261002
inventory_item_storage_profiles_legacy_20261002
inventory_item_template_*_legacy_20261002
inventory_item_templates_legacy_20261002
inventory_location_profiles_legacy_20261002
inventory_master_cleanup_*_20261002
inventory_phase1_*_backup_20260804
inventory_phase2a_*_20260804
inventory_product_families_legacy_20261002
inventory_remaining_*_20260805
inventory_serial_reconciliation_*_20260805
inventory_storage_profile_*_legacy_20261002
inventory_warehouse_*_legacy_20261002
```

The three `hrms_exit_*` tables inside `inventory_db` look like a mistaken cross-schema leftover. They are not Inventory module tables.

### 8.5 Important columns

**`inventory_items`**

`id, brand_id, item_code, sku, item_name, category_id, unit_id, item_type, hsn_code, barcode_value, description, standard_cost, standard_selling_price, reorder_level, minimum_order_quantity, maximum_stock_level, lead_time_days, batch_tracking_enabled, serial_tracking_enabled, expiry_tracking_enabled, warranty_tracking_enabled, is_asset_item, valuation_method, status, supply_policy, is_stockable, is_purchasable, is_saleable, is_manufacturable, is_returnable, is_qc_required, safety_stock, order_multiple, tax_category, weight_kg, length_cm, width_cm, height_cm, created_by_user_id, updated_by_user_id, created_at, updated_at, created_by_grid_id, updated_by_grid_id`

Item types: `raw_material`, `semi_finished`, `finished_goods`, `spare_part`, `consumable`, `packaging_material`, `asset_item`, `service_item`.

**`inventory_stock_balances`**

`id, brand_id, branch_id, warehouse_id, location_id, item_id, batch_id, serial_id, quantity_on_hand, reserved_quantity, available_quantity, average_cost, total_value, last_movement_at, status, created_at, updated_at`

**`inventory_stock_ledger`**

`id, brand_id, branch_id, warehouse_id, location_id, item_id, batch_id, serial_id, voucher_id, voucher_item_id, movement_date, movement_type, source_module, reference_type, reference_id, quantity_in, quantity_out, balance_after, unit_cost, total_value, remarks, created_by_user_id, created_at`

Movement types: `opening`, `stock_in`, `stock_out`, `transfer_in`, `transfer_out`, `adjustment_in`, `adjustment_out`, `reservation`, `reservation_release`, `physical_count_adjustment`.

**`inventory_inward_receipts`**

`id, brand_id, branch_id, receipt_no, source_type, source_reference, warehouse_id, status, work_state, assigned_user_id, claimed_at, submitted_by_user_id, submitted_at, reviewed_by_user_id, reviewed_at, review_note, stock_voucher_id, stock_voucher_no, posted_by_user_id, posted_at, created_by_user_id, created_at, updated_at`

**`inventory_outward_issues`**

`id, brand_id, branch_id, outward_no, source_type, source_request_id, source_reference, warehouse_id, assigned_user_id, claimed_at, receiver_name, destination, remarks, status, work_state, release_type, source_sync_status, stock_voucher_id, stock_voucher_no, created_by_user_id, issued_by_user_id, posted_at, cancelled_by_user_id, cancelled_at`

**`inventory_warehouses`**

`id, brand_id, branch_id, warehouse_code, warehouse_name, warehouse_type, manager_user_id, email, phone, address_line1, address_line2, city, state, country, pincode, is_default, status`

Warehouse types: `main`, `branch`, `production`, `transit`, `returns`, `scrap`, `third_party`.

**`inventory_warehouse_locations`**

Includes `location_type`, `is_stock_holding`, `is_receiving_staging`, `is_outbound_staging`, `is_qc_hold`, `is_quarantine`, `is_pickable`, `is_putaway_enabled`.

**`inventory_employees`**

`id, brand_id, branch_id, factor_user_id, employee_code, first_name, last_name, email, mobile, status, access_status, grid_id`

**`erp_requests`** (in `erp_db`)

Includes `request_no`, `request_type`, `source_module`, `target_module`, `requested_by_user_id`, `priority`, `request_status`, `approval_status`, `fulfillment_status`, `required_date`, `purpose`.

To see every column of a table:

```sql
SHOW COLUMNS FROM inventory_db.inventory_items;
SHOW COLUMNS FROM erp_db.erp_requests;
```

---

## 9. File storage

Config: `app\Config\Inventory_Storage.php`  
Path builder: `app\Services\Inventory\InventoryStorageService.php`

Physical files are user-owned:

```text
c:\Program Files\Ampps\www\files\users\{factor_user_id}\inventory\{domain}\{entity_id}\{type}\file.ext
```

Domains: `items`, `receiving`, `dispatch`, `transfers`, `returns`, `stock-adjustments`, `audits`, `other`

Types: `pod`, `photo`, `document`, `signature`, `evidence`, `image`

Database metadata lives in `inventory_documents` and `inventory_document_links`. Brand is an authorization context, not a folder owner. Do not store Inventory files under `brands/{brand_id}/inventory`.

The storage root is resolved through the shared files root used by HRMS. Production Linux path is `/var/www/html/files`. Local Windows uses the site `files` folder unless an env override is set.

---

## 10. Related modules

| Module | Relationship |
|---|---|
| Factor | Login, brands, branches, module grants, user photo |
| ERP requests (`erp_db`) | Request center headers and lines |
| Procurement | Receives purchase suggestions and purchase-type requests; later goods come back through Inwards |
| Manufacturing | Optional handoff; disabled by default |
| Sales | Can create Inventory requests through `POST /requests/from-sales` |
| Finance | Separate finance inventory screens exist; they are not this warehouse module |
| HRMS | Shares the files root convention. Inventory employees are `inventory_employees`, not HRMS employee rows |

---

## 11. Where to check

Open these paths in the editor or File Explorer.

| What you want | Path |
|---|---|
| This project guide | `c:\Program Files\Ampps\www\docs\inventory\INVENTORY_PROJECT.md` |
| Operator user guide index | `c:\Program Files\Ampps\www\docs\inventory\user-guide\00-README.md` |
| All routes and APIs | `c:\Program Files\Ampps\www\app\Config\Inventory_Routes.php` |
| Inventory DB connection | `c:\Program Files\Ampps\www\app\Config\Inventory_Database.php` |
| File storage config | `c:\Program Files\Ampps\www\app\Config\Inventory_Storage.php` |
| Page controller | `c:\Program Files\Ampps\www\app\Controllers\Inventory\InventoryController.php` |
| Auth, permissions, page map | `c:\Program Files\Ampps\www\app\Controllers\Inventory\InventoryBaseController.php` |
| Sidebar UI | `c:\Program Files\Ampps\www\app\Views\Inventory\index.php` |
| Page views | `c:\Program Files\Ampps\www\app\Views\Inventory\Pages\` |
| API controllers | `c:\Program Files\Ampps\www\API\V1\Inventory\` |
| Models | `c:\Program Files\Ampps\www\app\Models\Inventory\` |
| Table-name map | `c:\Program Files\Ampps\www\app\Models\Inventory\InventoryBaseModel.php` |
| Roles | `c:\Program Files\Ampps\www\app\Services\Inventory\InventoryOperationalRoleCatalog.php` |
| Factor grant check | `c:\Program Files\Ampps\www\app\Services\Inventory\InventoryModuleGrantService.php` |
| Frontend CSS / JS | `c:\Program Files\Ampps\www\Inventory_Assets\` |
| SQL patches | `c:\Program Files\Ampps\www\Inventory\DB\patches\` |
| Logistics SQL | `c:\Program Files\Ampps\www\database\inventory_logistics_challan_gate_20261126.sql` |
| Uploads | `c:\Program Files\Ampps\www\files\users\{id}\inventory\` |
| Factor dump you had open | `c:\Program Files\Ampps\www\Inventory\factor_db2 (3) (2).sql` |

In the browser, after login, open `/inventory`.

In MySQL / phpMyAdmin:

- warehouse tables → database `inventory_db`
- request tables → database `erp_db`
- login / brand / grant tables → database `factor_db2`

---

## 12. Suggested reading order

1. This file, sections 2 and 4, to learn folders and the user path.
2. `docs\inventory\user-guide\01-getting-started-and-roles.md`
3. The user-guide chapter for the screen you are about to test.
4. `app\Config\Inventory_Routes.php` when you need the exact API.
5. The matching model in `app\Models\Inventory\` when you need the table writes.
6. phpMyAdmin `inventory_db` to confirm the table and a posted voucher.

If a Logistics screen errors on this machine, check first whether `inventory_logistics_challans` exists. On 23 December 2026 it did not.
