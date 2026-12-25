<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Inventory Module Routes
|--------------------------------------------------------------------------
| Page routes return HTML.
| API routes return JSON.
| PHP 7.4.33 compatible.
|--------------------------------------------------------------------------
*/

$routes->group('inventory', ['namespace' => 'App\Controllers\Inventory'], function ($routes) {
    $routes->get('', 'InventoryController::index');
    $routes->get('/', 'InventoryController::index');
    $routes->get('page/(:segment)', 'InventoryController::page/$1');

    $routes->get('dashboard', 'InventoryController::index');
    $routes->get('requests', 'InventoryController::index');
    $routes->get('outwards', 'InventoryController::index');
    $routes->get('inwards', 'InventoryController::index');
    $routes->get('boms', 'InventoryController::index');

    $routes->get('item-masters', 'InventoryController::index');
    $routes->get('codes-labels', 'InventoryController::index');
    $routes->get('categories', 'InventoryController::index');
    $routes->get('units', 'InventoryController::index');
    $routes->get('items', 'InventoryController::index');
    $routes->get('warehouse-setup', 'InventoryController::warehouseSetupRedirect');
    $routes->get('warehouses', 'InventoryController::warehouseSetupRedirect');
    $routes->get('locations', 'InventoryController::warehouseSetupRedirect');
    $routes->get('opening-stock', 'InventoryController::index');

    $routes->get('stock-control', 'InventoryController::index');
    $routes->get('warehouse-stock', 'InventoryController::index');
    $routes->get('stock-ledger', 'InventoryController::index');
    $routes->get('stock-in', 'InventoryController::index');
    $routes->get('stock-out', 'InventoryController::index');
    $routes->get('stock-transfer', 'InventoryController::index');
    $routes->get('stock-adjustment', 'InventoryController::index');
    $routes->get('physical-stock-count', 'InventoryController::index');
    $routes->get('stock-audit', 'InventoryController::index');

    $routes->get('low-stock', 'InventoryController::index');
    $routes->get('no-movement', 'InventoryController::index');
    $routes->get('reorder-rules', 'InventoryController::index');
    $routes->get('purchase-suggestions', 'InventoryController::index');

    $routes->get('item-locator', 'InventoryController::itemLookupRedirect');

    $routes->get('live-tracking', 'InventoryController::openFromPath');
    $routes->get('logistics', 'InventoryController::openFromPath');
    $routes->get('logistics/(:segment)', 'InventoryController::openFromPath/$1');
    $routes->get('logistics/(:segment)/(:segment)', 'InventoryController::openFromPath/$1/$2');

    $routes->get('stock-summary', 'InventoryController::index');
    $routes->get('stock-ledger-report', 'InventoryController::index');
    $routes->get('warehouse-stock-report', 'InventoryController::index');
    $routes->get('item-movement-report', 'InventoryController::index');
    $routes->get('low-stock-report', 'InventoryController::index');
    $routes->get('valuation-report', 'InventoryController::index');
    $routes->get('transfer-report', 'InventoryController::index');
    $routes->get('adjustment-report', 'InventoryController::index');

    $routes->get('inventory-settings', 'InventoryController::index');
    $routes->get('numbering-rules', 'InventoryController::index');
    $routes->get('approval-rules', 'InventoryController::index');
    $routes->get('valuation-method', 'InventoryController::index');
    $routes->get('roles-permissions', 'InventoryController::index');
    $routes->get('my-profile', 'InventoryController::index');
    $routes->get('company-branches', 'InventoryController::index');
    $routes->get('employees', 'InventoryController::index');
});

$routes->group('api/v1/inventory', ['namespace' => 'Api\V1\Inventory'], function ($routes) {
    $routes->get('health', 'InventoryApiController::health');
    $routes->get('bootstrap', 'InventoryApiController::bootstrap');

    // Phase 3: canonical barcode/RFID lifecycle and unified Item Lookup.
    $routes->get('identifiers/schema-status', 'InventoryIdentifierApiController::schemaStatus');
    $routes->get('identifiers/workspace', 'InventoryIdentifierApiController::workspace');
    $routes->get('identifiers/registry', 'InventoryIdentifierApiController::registry');
    $routes->get('identifiers/targets', 'InventoryIdentifierApiController::targets');
    $routes->post('identifiers/generate', 'InventoryIdentifierApiController::generate');
    $routes->post('identifiers/save', 'InventoryIdentifierApiController::save');
    $routes->post('identifiers/status', 'InventoryIdentifierApiController::status');
    $routes->post('identifiers/verify', 'InventoryIdentifierApiController::verify');
    $routes->post('identifiers/replace', 'InventoryIdentifierApiController::replace');
    $routes->post('identifiers/print', 'InventoryIdentifierApiController::printLabel');
    $routes->get('identifiers/events/(:num)', 'InventoryIdentifierApiController::events/$1');
    $routes->get('identifiers/search', 'InventoryIdentifierApiController::search');
    $routes->get('identifiers/resolve', 'InventoryIdentifierApiController::resolve');
    $routes->get('identifiers/entity/(:segment)/(:num)', 'InventoryIdentifierApiController::entity/$1/$2');

    $routes->get('notifications', 'InventoryNotificationsApiController::list');
    $routes->post('notifications/read', 'InventoryNotificationsApiController::markRead');
    $routes->post('notifications/read-all', 'InventoryNotificationsApiController::markAllRead');

    $routes->get('dashboard/overview', 'InventoryDashboardApiController::overview');

    $routes->get('settings/inventory-settings', 'InventorySettingsApiController::inventorySettings');
    $routes->post('settings/inventory-settings/save', 'InventorySettingsApiController::saveInventorySettings');
    $routes->post('settings/inventory-settings/reset', 'InventorySettingsApiController::resetInventorySettings');

    $routes->get('settings/numbering-rules', 'InventorySettingsApiController::numberingRules');
    $routes->post('settings/numbering-rules/save', 'InventorySettingsApiController::saveNumberingRule');
    $routes->post('settings/numbering-rules/reset', 'InventorySettingsApiController::resetNumberingRules');
    $routes->post('settings/numbering-rules/preview', 'InventorySettingsApiController::previewNumberingRule');

    $routes->get('settings/valuation-method', 'InventorySettingsApiController::valuationMethod');
    $routes->post('settings/valuation-method/save', 'InventorySettingsApiController::saveValuationMethod');
    $routes->post('settings/valuation-method/reset', 'InventorySettingsApiController::resetValuationMethod');

    $routes->get('settings/approval-rules', 'InventorySettingsApiController::approvalRules');
    $routes->post('settings/approval-rules/save', 'InventorySettingsApiController::saveApprovalRules');
    $routes->post('settings/approval-rules/reset', 'InventorySettingsApiController::resetApprovalRules');
    $routes->post('settings/approval-rules/simulate', 'InventorySettingsApiController::simulateApprovalRule');

    $routes->get('employees', 'InventoryEmployeesApiController::index');
    $routes->post('employees/verify', 'InventoryEmployeesApiController::verify');
    $routes->post('employees/grid-sync', 'InventoryEmployeesApiController::gridSync');
    $routes->post('employees/store', 'InventoryEmployeesApiController::store');
    $routes->post('employees/(:num)/link', 'InventoryEmployeesApiController::link/$1');
    $routes->post('employees/(:num)/access', 'InventoryEmployeesApiController::setAccess/$1');

    $routes->get('access/roles-permissions', 'InventoryAccessApiController::rolesPermissions');
    $routes->post('access/roles-permissions/save-role-permissions', 'InventoryAccessApiController::saveRolePermissions');
    $routes->post('access/roles-permissions/save-user-access', 'InventoryAccessApiController::saveUserAccess');

    $routes->get('access/context-options', 'InventoryAccessApiController::contextOptions');
    $routes->post('access/context/switch', 'InventoryAccessApiController::switchContext');
    $routes->get('access/profile', 'InventoryAccessApiController::myProfile');
    $routes->post('access/profile/save', 'InventoryAccessApiController::saveMyProfile');
    $routes->post('access/profile/photo', 'InventoryAccessApiController::uploadProfilePhoto');
    $routes->get('access/company-branches', 'InventoryAccessApiController::companyBranches');
    $routes->post('access/company-branches/brand/save', 'InventoryAccessApiController::saveBrand');
    $routes->post('access/company-branches/branch/save', 'InventoryAccessApiController::saveBranch');
    $routes->post('access/company-branches/logo', 'InventoryAccessApiController::uploadCompanyLogo');

    $routes->get('masters/bootstrap', 'InventoryMastersApiController::bootstrap');
    $routes->get('masters/summary', 'InventoryMastersApiController::summary');
    $routes->get('masters/dropdowns', 'InventoryMastersApiController::dropdowns');

    $routes->get('masters/categories', 'InventoryMastersApiController::categories');
    $routes->post('masters/categories/save', 'InventoryMastersApiController::saveCategory');
    $routes->post('masters/categories/toggle', 'InventoryMastersApiController::toggleCategory');

    $routes->get('masters/units', 'InventoryMastersApiController::units');
    $routes->post('masters/units/save', 'InventoryMastersApiController::saveUnit');
    $routes->post('masters/units/toggle', 'InventoryMastersApiController::toggleUnit');

    $routes->get('masters/items', 'InventoryMastersApiController::items');
    $routes->post('masters/items/save', 'InventoryMastersApiController::saveItem');
    $routes->post('masters/items/toggle', 'InventoryMastersApiController::toggleItem');

    $routes->get('masters/warehouses', 'InventoryMastersApiController::warehouses');
    $routes->post('masters/warehouses/save', 'InventoryMastersApiController::saveWarehouse');
    $routes->post('masters/warehouses/toggle', 'InventoryMastersApiController::toggleWarehouse');

    $routes->get('masters/locations', 'InventoryMastersApiController::locations');
    $routes->post('masters/locations/save', 'InventoryMastersApiController::saveLocation');
    $routes->post('masters/locations/toggle', 'InventoryMastersApiController::toggleLocation');

    $routes->get('masters/opening-stock', 'InventoryMastersApiController::openingStock');
    $routes->post('masters/opening-stock/save', 'InventoryMastersApiController::saveOpeningStock');

    $routes->get('masters/items/details/(:num)', 'InventoryMastersApiController::itemDetails/$1');
    $routes->get('masters/items/uoms/(:num)', 'InventoryMastersApiController::itemUoms/$1');
    $routes->post('masters/items/uoms/save', 'InventoryMastersApiController::saveItemUom');

    $routes->get('masters/import-template', 'InventoryMastersApiController::importTemplate');
    $routes->post('masters/import/preview', 'InventoryMastersApiController::importPreview');
    $routes->post('masters/import/commit', 'InventoryMastersApiController::importCommit');
    $routes->get('masters/import/maps', 'InventoryMastersApiController::importMaps');
    $routes->post('masters/import/maps/save', 'InventoryMastersApiController::saveImportMap');

    // Packaging BOM recipes are separate from production BOMs and do not post stock.
    $routes->get('packaging/boms', 'InventoryPackagingBomApiController::workspace');
    $routes->get('packaging/boms/details/(:num)', 'InventoryPackagingBomApiController::details/$1');
    $routes->post('packaging/boms/save', 'InventoryPackagingBomApiController::save');
    $routes->post('packaging/boms/publish', 'InventoryPackagingBomApiController::publish');
    $routes->post('packaging/boms/toggle', 'InventoryPackagingBomApiController::toggle');

    $routes->get('production/boms/schema-status', 'InventoryBomApiController::schemaStatus');
    $routes->get('production/boms', 'InventoryBomApiController::workspace');
    $routes->get('production/boms/details/(:num)', 'InventoryBomApiController::details/$1');
    $routes->get('production/boms/item/(:num)', 'InventoryBomApiController::itemSummary/$1');
    $routes->post('production/boms/save', 'InventoryBomApiController::save');
    $routes->post('production/boms/submit', 'InventoryBomApiController::submit');
    $routes->post('production/boms/return', 'InventoryBomApiController::returnToDraft');
    $routes->post('production/boms/approve', 'InventoryBomApiController::approve');
    $routes->post('production/boms/version/create', 'InventoryBomApiController::createVersion');
    $routes->post('production/boms/clone', 'InventoryBomApiController::cloneBom');
    $routes->post('production/boms/toggle', 'InventoryBomApiController::toggle');

    $routes->get('stock-control/bootstrap', 'InventoryStockControlApiController::bootstrap');
    $routes->get('stock-control/summary', 'InventoryStockControlApiController::summary');
    $routes->get('stock-control/dropdowns', 'InventoryStockControlApiController::dropdowns');

    $routes->get('stock-control/warehouse-stock', 'InventoryStockControlApiController::warehouseStock');
    $routes->get('stock-control/stock-ledger', 'InventoryStockControlApiController::stockLedger');

    $routes->get('stock-control/stock-in', 'InventoryStockControlApiController::stockIn');
    $routes->post('stock-control/stock-in/save', 'InventoryStockControlApiController::saveStockIn');

    $routes->get('stock-control/stock-out', 'InventoryStockControlApiController::stockOut');
    $routes->post('stock-control/stock-out/save', 'InventoryStockControlApiController::saveStockOut');

    $routes->get('stock-control/stock-transfer', 'InventoryStockControlApiController::stockTransfer');
    $routes->post('stock-control/stock-transfer/save', 'InventoryStockControlApiController::saveStockTransfer');

    $routes->get('stock-control/stock-adjustment', 'InventoryStockControlApiController::stockAdjustment');
    $routes->post('stock-control/stock-adjustment/save', 'InventoryStockControlApiController::saveStockAdjustment');

    $routes->get('stock-control/physical-stock-count', 'InventoryStockControlApiController::physicalStockCount');
    $routes->post('stock-control/physical-stock-count/save', 'InventoryStockControlApiController::savePhysicalStockCount');
    $routes->get('stock-control/stock-audit', 'InventoryStockControlApiController::stockAudits');
    $routes->get('stock-control/stock-audit/(:num)', 'InventoryStockControlApiController::stockAudit/$1');
    $routes->post('stock-control/stock-audit/open', 'InventoryStockControlApiController::openStockAudit');
    $routes->post('stock-control/stock-audit/save', 'InventoryStockControlApiController::saveStockAuditCounts');
    $routes->post('stock-control/stock-audit/submit', 'InventoryStockControlApiController::submitStockAudit');
    $routes->post('stock-control/stock-audit/post', 'InventoryStockControlApiController::postStockAudit');
    $routes->post('stock-control/stock-audit/cancel', 'InventoryStockControlApiController::cancelStockAudit');

    $routes->get('planning/bootstrap', 'InventoryPlanningApiController::bootstrap');
    $routes->get('planning/dropdowns', 'InventoryPlanningApiController::dropdowns');
    $routes->get('planning/low-stock', 'InventoryPlanningApiController::lowStock');
    $routes->get('planning/no-movement', 'InventoryPlanningApiController::noMovement');
    $routes->post('planning/low-stock/create-suggestions', 'InventoryPlanningApiController::createSuggestionsFromLowStock');
    $routes->get('planning/reorder-rules', 'InventoryPlanningApiController::reorderRules');
    $routes->post('planning/reorder-rules/save', 'InventoryPlanningApiController::saveReorderRule');
    $routes->post('planning/reorder-rules/toggle', 'InventoryPlanningApiController::toggleReorderRule');

    $routes->get('planning/purchase-suggestions', 'InventoryPlanningApiController::purchaseSuggestions');
    $routes->post('planning/purchase-suggestions/generate', 'InventoryPlanningApiController::generatePurchaseSuggestions');
    $routes->post('planning/purchase-suggestions/update', 'InventoryPlanningApiController::updatePurchaseSuggestion');
    $routes->post('planning/purchase-suggestions/send', 'InventoryPlanningApiController::sendPurchaseSuggestions');

    // Standalone legacy Item Tracking APIs retired. Use /identifiers for shared item codes.

    // Canonical simplified Warehouse Setup workspace: warehouses, locations and system staging.
    $routes->get('warehouse-setup/workspace', 'InventoryWarehouseSetupApiController::workspace');
    $routes->get('warehouse-setup/warehouses/(:num)', 'InventoryWarehouseSetupApiController::warehouse/$1');
    $routes->post('warehouse-setup/warehouses/save', 'InventoryWarehouseSetupApiController::saveWarehouse');
    $routes->post('warehouse-setup/warehouses/toggle', 'InventoryWarehouseSetupApiController::toggleWarehouse');
    $routes->post('warehouse-setup/locations/save', 'InventoryWarehouseSetupApiController::saveLocation');
    $routes->post('warehouse-setup/locations/toggle', 'InventoryWarehouseSetupApiController::toggleLocation');

    // Inventory-owned warehouse location and inbound putaway foundation v1.
    $routes->get('warehouse-putaway/workspace', 'InventoryWarehousePutawayApiController::workspace');
    $routes->get('warehouse-putaway/warehouses', 'InventoryWarehousePutawayApiController::warehouses');
    $routes->post('warehouse-putaway/warehouses/save', 'InventoryWarehousePutawayApiController::saveWarehouse');
    $routes->post('warehouse-putaway/warehouses/toggle', 'InventoryWarehousePutawayApiController::toggleWarehouse');
    $routes->get('warehouse-putaway/locations', 'InventoryWarehousePutawayApiController::locations');
    $routes->post('warehouse-putaway/locations/save', 'InventoryWarehousePutawayApiController::saveLocation');
    $routes->post('warehouse-putaway/locations/toggle', 'InventoryWarehousePutawayApiController::toggleLocation');
    $routes->post('warehouse-putaway/locations/barcode', 'InventoryWarehousePutawayApiController::generateLocationBarcode');
    $routes->get('warehouse-putaway/item-locator', 'InventoryWarehousePutawayApiController::itemLocator');


    $routes->get('reports/dropdowns', 'InventoryReportsApiController::dropdowns');
    $routes->get('reports/stock-summary', 'InventoryReportsApiController::stockSummary');
    $routes->get('reports/stock-ledger-report', 'InventoryReportsApiController::stockLedgerReport');
    $routes->get('reports/warehouse-stock-report', 'InventoryReportsApiController::warehouseStockReport');
    $routes->get('reports/item-movement-report', 'InventoryReportsApiController::itemMovementReport');
    $routes->get('reports/low-stock-report', 'InventoryReportsApiController::lowStockReport');
    $routes->get('reports/valuation-report', 'InventoryReportsApiController::valuationReport');
    $routes->get('reports/transfer-report', 'InventoryReportsApiController::transferReport');
    $routes->get('reports/adjustment-report', 'InventoryReportsApiController::adjustmentReport');

    // Inwards V2: manual expected receipts and verified stock posting.
    $routes->get('inwards/overview', 'InventoryInwardsApiController::overview');
    $routes->get('inwards/show/(:num)', 'InventoryInwardsApiController::show/$1');
    $routes->post('inwards/create', 'InventoryInwardsApiController::create');
    $routes->post('inwards/assign', 'InventoryInwardsApiController::assign');
    $routes->post('inwards/claim', 'InventoryInwardsApiController::claim');
    $routes->post('inwards/release', 'InventoryInwardsApiController::release');
    $routes->post('inwards/submit', 'InventoryInwardsApiController::submit');
    $routes->post('inwards/review', 'InventoryInwardsApiController::review');
    $routes->post('inwards/record', 'InventoryInwardsApiController::record');
    $routes->post('inwards/rejected-goods/add', 'InventoryInwardsApiController::addRejectedGoods');
    $routes->post('inwards/rejected-goods/update', 'InventoryInwardsApiController::updateRejectedGoods');
    $routes->post('inwards/rejected-goods/remove', 'InventoryInwardsApiController::removeRejectedGoods');
    $routes->post('inwards/rejected-goods/place', 'InventoryInwardsApiController::confirmRejectedPlacement');
    $routes->post('inwards/rejected-goods/decide', 'InventoryInwardsApiController::decideRejectedGoods');
    $routes->post('inwards/rejected-goods/resolve', 'InventoryInwardsApiController::resolveRejectedGoods');
    $routes->post('inwards/assign-receiving-code', 'InventoryInwardsApiController::assignReceivingCode');
    $routes->post('inwards/print-receiving-label', 'InventoryInwardsApiController::printReceivingLabel');
    $routes->post('inwards/scan-identity', 'InventoryInwardsApiController::scanIdentity');



    $routes->post('inwards/cancel', 'InventoryInwardsApiController::cancel');
    $routes->post('inwards/confirm', 'InventoryInwardsApiController::confirm');

    // Outwards V2: one sidebar workspace, role-aware JSON API.
    $routes->get('outwards/overview', 'InventoryOutwardsApiController::overview');
    $routes->get('outwards/ready', 'InventoryOutwardsApiController::ready');
    $routes->get('outwards/stock', 'InventoryOutwardsApiController::stock');
    $routes->get('outwards/show/(:num)', 'InventoryOutwardsApiController::show/$1');
    $routes->post('outwards/prepare', 'InventoryOutwardsApiController::prepare');
    $routes->post('outwards/claim', 'InventoryOutwardsApiController::claim');
    $routes->post('outwards/submit', 'InventoryOutwardsApiController::submit');
    $routes->post('outwards/review', 'InventoryOutwardsApiController::review');
    $routes->post('outwards/release', 'InventoryOutwardsApiController::release');
    $routes->post('outwards/assign', 'InventoryOutwardsApiController::assign');
    $routes->post('outwards/pick', 'InventoryOutwardsApiController::pick');
    $routes->post('outwards/damage', 'InventoryOutwardsApiController::reportDamage');
    $routes->get('damage-recovery', 'InventoryDamageRecoveryApiController::index');
    $routes->post('damage-recovery/transition', 'InventoryDamageRecoveryApiController::transition');
    $routes->post('outwards/cancel', 'InventoryOutwardsApiController::cancel');
    $routes->post('outwards/handover', 'InventoryOutwardsApiController::handover');

    $routes->get('logistics/handovers', 'InventoryLogisticsHandoverApiController::index');
    $routes->post('logistics/handovers', 'InventoryLogisticsHandoverApiController::create');
    $routes->get('logistics/handovers/ready', 'InventoryLogisticsHandoverApiController::ready');
    $routes->get('logistics/handovers/receiver', 'InventoryLogisticsHandoverApiController::receiver');
    $routes->get('logistics/handovers/outward/(:num)', 'InventoryLogisticsHandoverApiController::outwardLines/$1');
    $routes->get('logistics/handovers/show/(:num)', 'InventoryLogisticsHandoverApiController::show/$1');
    $routes->post('logistics/handovers/confirm', 'InventoryLogisticsHandoverApiController::confirm');
    $routes->post('logistics/handovers/cancel', 'InventoryLogisticsHandoverApiController::cancel');
    $routes->post('logistics/handovers/recover', 'InventoryLogisticsHandoverApiController::recover');
    $routes->post('logistics/handovers/acknowledge', 'InventoryLogisticsHandoverApiController::acknowledge');

    $routes->get('logistics/documents/overview', 'InventoryLogisticsDocumentApiController::overview');
    $routes->get('logistics/documents/challans', 'InventoryLogisticsDocumentApiController::challans');
    $routes->get('logistics/documents/challans/(:num)', 'InventoryLogisticsDocumentApiController::challan/$1');
    $routes->post('logistics/documents/challans', 'InventoryLogisticsDocumentApiController::saveChallan');
    $routes->post('logistics/documents/challans/generate', 'InventoryLogisticsDocumentApiController::generateDocuments');
    $routes->post('logistics/documents/challans/approve', 'InventoryLogisticsDocumentApiController::approveChallan');
    $routes->post('logistics/documents/challans/cancel', 'InventoryLogisticsDocumentApiController::cancelChallan');
    $routes->get('logistics/documents/challans/(:num)/print', 'InventoryLogisticsDocumentApiController::printChallan/$1');
    $routes->get('logistics/documents/challans/(:num)/pdf', 'InventoryLogisticsDocumentApiController::pdfChallan/$1');
    $routes->get('logistics/documents/passes', 'InventoryLogisticsDocumentApiController::passes');
    $routes->get('logistics/documents/passes/(:num)', 'InventoryLogisticsDocumentApiController::pass/$1');
    $routes->post('logistics/documents/passes', 'InventoryLogisticsDocumentApiController::createPass');
    $routes->post('logistics/documents/passes/approve', 'InventoryLogisticsDocumentApiController::approvePass');
    $routes->post('logistics/documents/passes/exit', 'InventoryLogisticsDocumentApiController::exitPass');
    $routes->get('logistics/documents/passes/(:num)/print', 'InventoryLogisticsDocumentApiController::printPass/$1');
    $routes->get('logistics/documents/passes/(:num)/pdf', 'InventoryLogisticsDocumentApiController::pdfPass/$1');
    $routes->get('logistics/documents/returns', 'InventoryLogisticsDocumentApiController::returns');
    $routes->get('logistics/documents/returns/(:num)', 'InventoryLogisticsDocumentApiController::returnDetail/$1');
    $routes->post('logistics/documents/returns', 'InventoryLogisticsDocumentApiController::recordReturn');
    $routes->post('logistics/documents/returns/accept', 'InventoryLogisticsDocumentApiController::acceptReturn');
    $routes->post('logistics/documents/returns/extend', 'InventoryLogisticsDocumentApiController::extendReturn');
    $routes->post('logistics/documents/returns/write-off', 'InventoryLogisticsDocumentApiController::writeOff');
    $routes->get('logistics/documents/ready', 'InventoryLogisticsDocumentApiController::ready');
    $routes->get('logistics/documents/outward/(:num)', 'InventoryLogisticsDocumentApiController::outwardLines/$1');
    $routes->get('logistics/documents/receivers', 'InventoryLogisticsDocumentApiController::receivers');
    $routes->get('logistics/documents/warehouses', 'InventoryLogisticsDocumentApiController::warehouses');
    $routes->post('outwards/retry-sync', 'InventoryOutwardsApiController::retrySync');

    $routes->get('requests/bootstrap', 'InventoryRequestsApiController::bootstrap');
    $routes->get('requests/summary', 'InventoryRequestsApiController::summary');
    $routes->get('requests/dropdowns', 'InventoryRequestsApiController::dropdowns');

    $routes->get('requests', 'InventoryRequestsApiController::list');
    $routes->get('requests/list', 'InventoryRequestsApiController::list');

    $routes->get('requests/show/(:num)', 'InventoryRequestsApiController::show/$1');
    $routes->get('requests/(:num)', 'InventoryRequestsApiController::show/$1');

    $routes->post('requests/create', 'InventoryRequestsApiController::create');
    $routes->post('requests/from-sales', 'InventoryRequestsApiController::createFromSales');
    $routes->post('requests/status', 'InventoryRequestsApiController::status');
    $routes->post('requests/comment', 'InventoryRequestsApiController::comment');

    $routes->post('requests/check-stock/(:num)', 'InventoryRequestsApiController::checkStock/$1');
    $routes->post('requests/reserve-stock/(:num)', 'InventoryRequestsApiController::reserveStock/$1');
    $routes->post('requests/issue-stock/(:num)', 'InventoryRequestsApiController::issueStock/$1');

    $routes->get('requests/supply-plan/(:num)', 'InventoryRequestsApiController::supplyPlan/$1');
    $routes->post('requests/supply-plan/(:num)/generate', 'InventoryRequestsApiController::generateSupplyPlan/$1');
    $routes->post('requests/supply-plan/(:num)/reserve', 'InventoryRequestsApiController::reserveSupplyPlanStock/$1');
    $routes->post('requests/supply-plan/(:num)/manufacturing', 'InventoryRequestsApiController::sendManufacturingRequirement/$1');
    $routes->post('requests/supply-plan/(:num)/procurement', 'InventoryRequestsApiController::sendComponentShortages/$1');
    $routes->post('requests/supply-plan/(:num)/outbound', 'InventoryRequestsApiController::createOutboundFromRequest/$1');

    // Future Manufacturing integration boundary. Disabled by default.
    $routes->get('manufacturing-integration/status', 'InventoryManufacturingIntegrationApiController::status');
    $routes->get('manufacturing-integration/links', 'InventoryManufacturingIntegrationApiController::links');
    $routes->get('manufacturing-integration/links/(:num)', 'InventoryManufacturingIntegrationApiController::link/$1');
    $routes->post('manufacturing-integration/settings/save', 'InventoryManufacturingIntegrationApiController::saveSettings');
    $routes->post('manufacturing-integration/settings/rotate-key', 'InventoryManufacturingIntegrationApiController::rotateKey');
    $routes->post('manufacturing-integration/reconcile', 'InventoryManufacturingIntegrationApiController::reconcile');
    $routes->post('manufacturing-integration/callback', 'InventoryManufacturingCallbackApiController::receive');
});
