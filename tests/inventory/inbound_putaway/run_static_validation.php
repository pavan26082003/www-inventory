<?php
/**
 * Inventory Inbound Expected Lines + Putaway Corrections v1.
 * Read-only static validation for the current ERP workspace layout.
 * PHP 7.4 compatible.
 */

$workspaceRoot = realpath(__DIR__ . '/../../..');
if ($workspaceRoot === false) {
    fwrite(STDERR, "Unable to resolve workspace root.\n");
    exit(2);
}

$checks = array();
$add = function (string $name, bool $passed, string $detail = '') use (&$checks): void {
    $checks[] = array('name' => $name, 'passed' => $passed, 'detail' => $detail);
};
$read = function (string $relative) use ($workspaceRoot): string {
    $path = $workspaceRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    return is_file($path) ? (string) file_get_contents($path) : '';
};
$containsAll = function (string $haystack, array $needles): bool {
    foreach ($needles as $needle) {
        if (strpos($haystack, $needle) === false) {
            return false;
        }
    }
    return true;
};

$workflow = $read('app/Models/Inventory/InventoryInboundWorkflowModel.php');
$logistics = $read('app/Models/Inventory/InventoryLogisticsModel.php');
$putaway = $read('app/Models/Inventory/InventoryWarehousePutawayModel.php');
$routes = $read('app/Config/Inventory_Routes.php');
$controller = $read('API/V1/Inventory/InventoryWarehousePutawayApiController.php');
$inboundView = $read('app/Views/Inventory/Pages/Logistics/inbound-deliveries.php');
$migration = $read('database/inventory_inbound_expected_lines_putaway_v1/02-apply.sql');

$add('Authoritative expected-line model exists', $workflow !== '');
$add('Expected lines and receipt-wave methods exist', $containsAll($workflow, array(
    'function syncSourcePreview',
    'function replaceManualLines',
    'function saveReceivingLines',
    'inventory_inbound_receipt_events',
    'inventory_inbound_receipt_event_lines',
)));
$add('Inbound UOM reads match the installed Item Master schema', $containsAll($workflow, array(
    'u.unit_short_name AS unit_code',
    'SELECT unit_short_name AS unit_code FROM inventory_units',
)) && strpos($logistics, 'u.unit_short_name AS unit_code') !== false);
$add('Receiving validates disposition against physical receipt', $containsAll($workflow, array(
    'Every physically received unit must be classified',
    'This receipt exceeds the remaining expected quantity',
)));
$add('Tracked receipt is fail-closed', strpos($workflow, 'Authoritative tracked receiving is intentionally blocked') !== false);
$add('Exception stock uses official posting service', $containsAll($workflow, array(
    'InventoryStockPostingService',
    "'reference_type' => 'inbound_receiving_exception'",
)));
$add('Manual inbound saves expected items', $containsAll($logistics, array(
    'replaceManualLines',
    'Manual inbound requires an authorised receipt reason',
    'Add at least one expected item to the manual inbound',
)));
$add('PO inbound may be created unassigned', $containsAll($logistics, array(
    'createExpectedInboundFromPurchaseOrder',
    "'allow_unassigned' => true",
)));
$add('Replacement inbound may be created unassigned', $containsAll($logistics, array(
    'createReplacementInboundFromPrn',
    "'reference_type' => 'prn_replacement'",
)));
$add('Gate-in required before receipt wave', strpos($logistics, 'Complete Gate-In before recording receiving quantities.') !== false);
$add('Strict inbound state transition guard exists', $containsAll($logistics, array(
    'function assertInboundStatusTransition',
    "'expected' => array('arrived', 'cancelled')",
    "'checking' => array('received', 'rejected', 'cancelled')",
)));
$add('Putaway carries authoritative receipt cost', $containsAll($putaway, array(
    'JOIN inventory_inbound_receiving_lines rl',
    "'unit_cost' => max(0, (float) (\$allocation['unit_cost'] ?? 0))",
)));
$add('Putaway correction actions exist', $containsAll($putaway, array(
    'function updatePutawayAllocation',
    'function cancelPutawayAllocation',
    'function flagPutawayAllocation',
    'function cancelPutawayTask',
)));
$add('Putaway stock is delegated to official service', strpos($putaway, '(new InventoryStockPostingService())->postMovement') !== false);
$directWritePattern = '/(?:INSERT\s+INTO|UPDATE|DELETE\s+FROM)\s+\x60?inventory_stock_(?:balances|ledger|vouchers|voucher_items)\x60?/i';
$add('New workflow does not directly write stock authority tables', preg_match($directWritePattern, $workflow) !== 1);
$add('Putaway model does not directly write stock authority tables', preg_match($directWritePattern, $putaway) !== 1);
$add('New putaway action routes are registered', $containsAll($routes, array(
    'tasks/allocation/update',
    'tasks/allocation/cancel',
    'tasks/allocation/status',
    'tasks/cancel',
)));
$add('New route controller methods exist', $containsAll($controller, array(
    'function updatePutawayAllocation',
    'function cancelPutawayAllocation',
    'function flagPutawayAllocation',
    'function cancelPutawayTask',
)));
$add('Manual inbound item editor exists', $containsAll($inboundView, array(
    'data-manual-item-search',
    'data-add-manual-item',
    'data-manual-item-rows',
    'collectManualItems',
)));
$add('Corrected migration creates required structures', $containsAll($migration, array(
    'inventory_inbound_delivery_items',
    'inventory_inbound_receipt_events',
    'inventory_inbound_receipt_event_lines',
    'uq_inv_putaway_task_wave',
    'HAVING COUNT(*) = 1',
)));
$add('Migration avoids delimiter and helper procedures',
    strpos($migration, 'DELIMITER') === false
    && strpos($migration, 'CREATE PROCEDURE') === false
);

$failed = array_values(array_filter($checks, function (array $check): bool {
    return !$check['passed'];
}));
$result = array(
    'suite' => 'inventory_inbound_expected_lines_putaway_corrections_v1_static',
    'php_version' => PHP_VERSION,
    'workspace_root' => $workspaceRoot,
    'total' => count($checks),
    'passed' => count($checks) - count($failed),
    'failed' => count($failed),
    'checks' => $checks,
);

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit(empty($failed) ? 0 : 1);
