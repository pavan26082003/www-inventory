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
    $routes->get('boms', 'InventoryController::index');

    $routes->get('item-masters', 'InventoryController::index');
    $routes->get('categories', 'InventoryController::index');
    $routes->get('units', 'InventoryController::index');
    $routes->get('items', 'InventoryController::index');
    $routes->get('warehouses', 'InventoryController::index');
    $routes->get('locations', 'InventoryController::index');
    $routes->get('storage-profiles', 'InventoryController::index');
    $routes->get('opening-stock', 'InventoryController::index');

    $routes->get('warehouse-stock', 'InventoryController::index');
    $routes->get('stock-ledger', 'InventoryController::index');
    $routes->get('stock-in', 'InventoryController::index');
    $routes->get('stock-out', 'InventoryController::index');
    $routes->get('stock-transfer', 'InventoryController::index');
    $routes->get('stock-adjustment', 'InventoryController::index');
    $routes->get('physical-stock-count', 'InventoryController::index');

    $routes->get('low-stock', 'InventoryController::index');
    $routes->get('reorder-rules', 'InventoryController::index');
    $routes->get('purchase-suggestions', 'InventoryController::index');

    $routes->get('batches', 'InventoryController::index');
    $routes->get('serial-numbers', 'InventoryController::index');
    $routes->get('expiry-warranty', 'InventoryController::index');
    $routes->get('barcode-labels', 'InventoryController::index');
    $routes->get('rfid-tags', 'InventoryController::index');
    $routes->get('scan-lookup', 'InventoryController::index');
    $routes->get('item-locator', 'InventoryController::index');

    $routes->get('inbound-deliveries', 'InventoryController::index');
    $routes->get('putaway', 'InventoryController::index');
    $routes->get('purchase-returns', 'InventoryController::index');
    $routes->get('outbound-dispatch', 'InventoryController::index');
    $routes->get('live-tracking', 'InventoryController::index');
    $routes->get('gate-pass', 'InventoryController::index');
    $routes->get('proof-of-delivery', 'InventoryController::index');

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
});

$routes->group('api/v1/inventory', ['namespace' => 'Api\V1\Inventory'], function ($routes) {
    $routes->get('health', 'InventoryApiController::health');
    $routes->get('bootstrap', 'InventoryApiController::bootstrap');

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
    $routes->post('masters/items/defaults', 'InventoryMastersApiController::itemDefaults');
    $routes->get('masters/items/defaults', 'InventoryMastersApiController::itemDefaults');
    $routes->post('masters/items/clone', 'InventoryMastersApiController::cloneItem');

    $routes->get('masters/attributes', 'InventoryMastersApiController::attributes');
    $routes->post('masters/attributes/save', 'InventoryMastersApiController::saveAttribute');
    $routes->post('masters/attributes/toggle', 'InventoryMastersApiController::toggleAttribute');

    $routes->get('masters/templates', 'InventoryMastersApiController::templates');
    $routes->get('masters/templates/details/(:num)', 'InventoryMastersApiController::templateDetails/$1');
    $routes->get('masters/templates/schema/(:num)', 'InventoryMastersApiController::templateSchema/$1');
    $routes->post('masters/templates/save', 'InventoryMastersApiController::saveTemplate');
    $routes->post('masters/templates/clone', 'InventoryMastersApiController::cloneTemplate');
    $routes->post('masters/templates/toggle', 'InventoryMastersApiController::toggleTemplate');

    $routes->get('masters/families', 'InventoryMastersApiController::families');
    $routes->get('masters/families/details/(:num)', 'InventoryMastersApiController::familyDetails/$1');
    $routes->post('masters/families/save', 'InventoryMastersApiController::saveFamily');
    $routes->post('masters/families/toggle', 'InventoryMastersApiController::toggleFamily');

    $routes->get('masters/items/uoms/(:num)', 'InventoryMastersApiController::itemUoms/$1');
    $routes->post('masters/items/uoms/save', 'InventoryMastersApiController::saveItemUom');

    $routes->post('masters/import/preview', 'InventoryMastersApiController::importPreview');
    $routes->post('masters/import/commit', 'InventoryMastersApiController::importCommit');
    $routes->get('masters/import/maps', 'InventoryMastersApiController::importMaps');
    $routes->post('masters/import/maps/save', 'InventoryMastersApiController::saveImportMap');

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

    $routes->get('planning/bootstrap', 'InventoryPlanningApiController::bootstrap');
    $routes->get('planning/dropdowns', 'InventoryPlanningApiController::dropdowns');
    $routes->get('planning/low-stock', 'InventoryPlanningApiController::lowStock');
    $routes->post('planning/low-stock/create-suggestions', 'InventoryPlanningApiController::createSuggestionsFromLowStock');
    $routes->get('planning/reorder-rules', 'InventoryPlanningApiController::reorderRules');
    $routes->post('planning/reorder-rules/save', 'InventoryPlanningApiController::saveReorderRule');
    $routes->post('planning/reorder-rules/toggle', 'InventoryPlanningApiController::toggleReorderRule');

    $routes->get('planning/purchase-suggestions', 'InventoryPlanningApiController::purchaseSuggestions');
    $routes->post('planning/purchase-suggestions/generate', 'InventoryPlanningApiController::generatePurchaseSuggestions');
    $routes->post('planning/purchase-suggestions/update', 'InventoryPlanningApiController::updatePurchaseSuggestion');
    $routes->post('planning/purchase-suggestions/send', 'InventoryPlanningApiController::sendPurchaseSuggestions');

    $routes->get('tracking/bootstrap', 'InventoryTrackingApiController::bootstrap');
    $routes->get('tracking/dropdowns', 'InventoryTrackingApiController::dropdowns');
    $routes->get('tracking/batches', 'InventoryTrackingApiController::batches');
    $routes->post('tracking/batches/save', 'InventoryTrackingApiController::saveBatch');
    $routes->post('tracking/batches/toggle', 'InventoryTrackingApiController::toggleBatch');

    $routes->get('tracking/serial-numbers', 'InventoryTrackingApiController::serialNumbers');
    $routes->post('tracking/serial-numbers/save', 'InventoryTrackingApiController::saveSerial');
    $routes->post('tracking/serial-numbers/toggle', 'InventoryTrackingApiController::toggleSerial');

    $routes->get('tracking/expiry-warranty', 'InventoryTrackingApiController::expiryWarranty');

    $routes->get('tracking/barcode-labels', 'InventoryTrackingApiController::barcodeLabels');
    $routes->post('tracking/barcode-labels/save', 'InventoryTrackingApiController::saveBarcodeLabel');
    $routes->post('tracking/barcode-labels/toggle', 'InventoryTrackingApiController::toggleBarcodeLabel');
    $routes->post('tracking/barcode-labels/print', 'InventoryTrackingApiController::printBarcodeLabel');

    $routes->get('tracking/rfid-tags', 'InventoryTrackingApiController::rfidTags');
    $routes->get('tracking/scan-lookup', 'InventoryTrackingApiController::scanLookup');

    $routes->post('tracking/rfid-tags/save', 'InventoryTrackingApiController::saveRfidTag');
    $routes->post('tracking/rfid-tags/toggle', 'InventoryTrackingApiController::toggleRfidTag');



    $routes->get('logistics/inbound-deliveries', 'InventoryLogisticsApiController::inboundDeliveries');
    $routes->get('logistics/inbound-deliveries/detail/(:num)', 'InventoryLogisticsApiController::inboundDeliveryDetail/$1');
    $routes->post('logistics/inbound-deliveries/save', 'InventoryLogisticsApiController::saveInboundDelivery');
    $routes->post('logistics/inbound-deliveries/status', 'InventoryLogisticsApiController::updateInboundDeliveryStatus');
    $routes->post('logistics/inbound-deliveries/gate-pass', 'InventoryLogisticsApiController::createInboundGatePass');
    $routes->post('logistics/inbound-deliveries/post-stock', 'InventoryLogisticsApiController::postStockInFromInbound');
    $routes->post('logistics/inbound-deliveries/receiving-lines', 'InventoryLogisticsApiController::saveInboundReceivingLines');
    $routes->get('logistics/inbound-deliveries/receiving-lines/(:num)', 'InventoryLogisticsApiController::getInboundReceivingLines/$1');
    $routes->get('logistics/inbound-deliveries/purchase-return-prefill/(:num)', 'InventoryLogisticsApiController::purchaseReturnPrefillFromInbound/$1');
    $routes->post('logistics/inbound-deliveries/purchase-return/(:num)', 'InventoryLogisticsApiController::createPurchaseReturnFromInbound/$1');
    $routes->get('logistics/purchase-returns', 'InventoryLogisticsApiController::purchaseReturns');
    $routes->get('logistics/purchase-returns/detail/(:num)', 'InventoryLogisticsApiController::purchaseReturnDetail/$1');
    $routes->post('logistics/purchase-returns/dispatch', 'InventoryLogisticsApiController::dispatchPurchaseReturn');

    $routes->get('logistics/outbound-dispatch', 'InventoryLogisticsApiController::outboundDispatch');
    $routes->post('logistics/outbound-dispatch/save', 'InventoryLogisticsApiController::saveOutboundDispatch');
    $routes->post('logistics/outbound-dispatch/status', 'InventoryLogisticsApiController::updateOutboundDispatchStatus');
    $routes->post('logistics/outbound-dispatch/gate-pass', 'InventoryLogisticsApiController::createOutboundGatePass');
    $routes->post('logistics/outbound-dispatch/pod', 'InventoryLogisticsApiController::saveProofOfDelivery');
    $routes->post('logistics/outbound-dispatch/post-stock', 'InventoryLogisticsApiController::postStockOutFromDispatch');
    $routes->post('logistics/outbound-dispatch/lines/save', 'InventoryLogisticsApiController::saveOutboundDispatchLines');
    $routes->post('logistics/outbound-dispatch/progress', 'InventoryLogisticsApiController::updateOutboundLineProgress');
    $routes->post('logistics/outbound-dispatch/package/save', 'InventoryLogisticsApiController::saveOutboundPackage');
    $routes->post('logistics/outbound-dispatch/exception/report', 'InventoryLogisticsApiController::reportOutboundException');
    $routes->post('logistics/outbound-dispatch/exception/resolve', 'InventoryLogisticsApiController::resolveOutboundException');
    $routes->post('logistics/outbound-dispatch/return/create', 'InventoryLogisticsApiController::createOutboundReturn');
    $routes->post('logistics/outbound-dispatch/return/receive', 'InventoryLogisticsApiController::receiveOutboundReturn');
    $routes->post('logistics/outbound-dispatch/(:num)/lines/seed', 'InventoryLogisticsApiController::seedOutboundDispatchLines/$1');
    $routes->get('logistics/outbound-dispatch/(:num)', 'InventoryLogisticsApiController::outboundDispatchDetail/$1');


    $routes->get('logistics/gate-pass', 'InventoryLogisticsApiController::gatePass');
    $routes->post('logistics/gate-pass/save', 'InventoryLogisticsApiController::saveGatePass');
    $routes->post('logistics/gate-pass/status', 'InventoryLogisticsApiController::updateGatePassStatus');

    $routes->get('logistics/proof-of-delivery', 'InventoryLogisticsApiController::proofOfDelivery');
    $routes->post('logistics/proof-of-delivery/save', 'InventoryLogisticsApiController::saveProofOfDelivery');
    $routes->post('logistics/proof-of-delivery/verify', 'InventoryLogisticsApiController::markProofOfDelivery');

    // Inventory-owned warehouse location and inbound putaway foundation v1.
    $routes->get('warehouse-putaway/workspace', 'InventoryWarehousePutawayApiController::workspace');
    $routes->get('warehouse-putaway/warehouses', 'InventoryWarehousePutawayApiController::warehouses');
    $routes->post('warehouse-putaway/warehouses/save', 'InventoryWarehousePutawayApiController::saveWarehouse');
    $routes->post('warehouse-putaway/warehouses/toggle', 'InventoryWarehousePutawayApiController::toggleWarehouse');
    $routes->get('warehouse-putaway/locations', 'InventoryWarehousePutawayApiController::locations');
    $routes->post('warehouse-putaway/locations/save', 'InventoryWarehousePutawayApiController::saveLocation');
    $routes->post('warehouse-putaway/locations/toggle', 'InventoryWarehousePutawayApiController::toggleLocation');
    $routes->post('warehouse-putaway/locations/barcode', 'InventoryWarehousePutawayApiController::generateLocationBarcode');
    $routes->get('warehouse-putaway/storage-profiles', 'InventoryWarehousePutawayApiController::storageProfiles');
    $routes->post('warehouse-putaway/storage-profiles/save', 'InventoryWarehousePutawayApiController::saveStorageProfile');
    $routes->get('warehouse-putaway/tasks', 'InventoryWarehousePutawayApiController::putawayTasks');
    $routes->post('warehouse-putaway/tasks/create', 'InventoryWarehousePutawayApiController::createPutawayTask');
    $routes->post('warehouse-putaway/tasks/assign', 'InventoryWarehousePutawayApiController::assignPutaway');
    $routes->post('warehouse-putaway/tasks/confirm', 'InventoryWarehousePutawayApiController::confirmPutaway');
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
