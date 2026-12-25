<?php
/** Focused Inventory stock/request/BOM rework validation. Disposable clones only. */
error_reporting(E_ALL);
ini_set('display_errors', '1');
define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$root = dirname(__DIR__, 3);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Inventory\InventoryBomModel;
use App\Models\Inventory\InventoryMastersModel;
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryStockControlModel;
use App\Models\Inventory\InventoryStockPostingService;
use App\Models\Inventory\InventoryWarehouseSetupModel;
use Config\ERP_Database;
use Config\Inventory_Database;

$inventoryName = (string) getenv('INVENTORY_DB_DATABASE');
$erpName = (string) getenv('ERP_DB_DATABASE');
if (strpos($inventoryName, 'inventory_rework_test_') !== 0 || strpos($erpName, 'erp_rework_test_') !== 0) {
    fwrite(STDERR, "Disposable Inventory and ERP clones are required.\n");
    exit(2);
}

$inventory = Inventory_Database::connect();
$erp = ERP_Database::connect();
$ctx = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 1);
$tag = 'SRB' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
$pass = 0;
$fail = 0;
function srbCheck($condition, $label)
{
    global $pass, $fail;
    echo ($condition ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $condition ? $pass++ : $fail++;
}
function srbRejects($label, callable $callback, $messagePart = '')
{
    try {
        $callback();
        srbCheck(false, $label);
    } catch (Throwable $e) {
        srbCheck($messagePart === '' || stripos($e->getMessage(), $messagePart) !== false, $label);
    }
}
function srbFileContains($relative, array $needles)
{
    $text = file_get_contents(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative));
    if ($text === false) return false;
    foreach ($needles as $needle) if (strpos($text, $needle) === false) return false;
    return true;
}

try {
    srbCheck(srbFileContains('app/Views/Inventory/Pages/Masters/items.php', array('data-item-id', 'Overview', 'Stock', 'BOM', 'Activity')), 'item drawer uses delegated item IDs and four tabs');
    srbCheck(srbFileContains('app/Views/Inventory/Pages/Masters/warehouse-setup.php', array('data-warehouse-id', 'data-location-id', 'Locations', 'Stock', 'Activity')), 'warehouse/location delegated drawers are present');
    srbCheck(srbFileContains('app/Views/Inventory/Pages/Masters/categories.php', array('data-category-id', "closest('[data-category-id]')")), 'category row click is delegated');
    srbCheck(srbFileContains('app/Views/Inventory/Pages/Masters/units.php', array('data-unit-id', "closest('[data-unit-id]')")), 'unit row click is delegated');
    srbCheck(srbFileContains('app/Views/Inventory/Pages/Masters/item-import.php', array('Upload', 'Check Data', 'Preview', 'Import Valid Rows', 'Download Error Report')), 'four-step import and valid/error actions are present');
    srbCheck(srbFileContains('app/Views/Inventory/Pages/Requests/requests.php', array('New Request', 'Incoming Requests', 'My Requests', 'Fulfillment', 'Completed', 'Material Requirement', 'Fulfil from Stock')), 'Request Center queues, POS request, BOM and fulfillment controls are present');
    srbCheck(srbFileContains('app/Views/Inventory/Pages/StockControl/stock-control.php', array('Overview', 'Stock In', 'Stock Out', 'Current Stock', 'Stock Ledger')), 'unified Stock Control tabs are present');
    srbCheck(srbFileContains('app/Models/Inventory/InventoryRequestsModel.php', array('InventoryStockPostingService', "'reference_type' => 'erp_request'", "'issue_mode'=>'canonical_stock_out'")), 'request fulfillment is routed through canonical Stock Out');

    $masters = new InventoryMastersModel($inventory);
    $category = $masters->saveCategory($ctx, array('category_code' => $tag, 'category_name' => $tag . ' Category', 'status' => 'active'));
    $unit = $masters->saveUnit($ctx, array('unit_name' => $tag . ' Unit', 'unit_short_name' => substr($tag, 0, 10), 'decimal_allowed' => 1, 'status' => 'active'));
    $itemIds = array();
    foreach (array('A', 'B', 'C', 'D') as $suffix) {
        $saved = $masters->saveItem($ctx, array(
            'item_code' => $tag . '-' . $suffix,
            'sku' => $tag . '-SKU-' . $suffix,
            'item_name' => $tag . ' Item ' . $suffix,
            'description' => 'Disposable Inventory rework validation item ' . $suffix . '.',
            'category_id' => $category['id'],
            'unit_id' => $unit['id'],
            'use_case' => 'manufacture',
            'tracking' => 'none',
            'status' => 'active',
        ));
        $itemIds[$suffix] = (int) $saved['id'];
    }

    $bom = new InventoryBomModel($inventory);
    $saveBom = function ($output, $component, $code) use ($bom, $ctx, $unit, $tag) {
        return $bom->saveBom($ctx, array(
            'bom_code' => $tag . '-' . $code,
            'bom_name' => $tag . ' ' . $code,
            'output_item_id' => $output,
            'output_quantity' => 1,
            'output_uom_id' => $unit['id'],
            'lines' => array(array('component_item_id' => $component, 'component_quantity' => 1, 'component_uom_id' => $unit['id'])),
        ));
    };
    srbRejects('direct BOM self-cycle rejected while saving draft', function () use ($saveBom, $itemIds) { $saveBom($itemIds['D'], $itemIds['D'], 'D-D'); }, 'own BOM component');
    $savedA = $saveBom($itemIds['A'], $itemIds['B'], 'A-B');
    $saveBom($itemIds['B'], $itemIds['C'], 'B-C');
    srbRejects('indirect BOM A-B-C-A cycle rejected while saving draft', function () use ($saveBom, $itemIds) { $saveBom($itemIds['C'], $itemIds['A'], 'C-A'); }, 'circular');
    $masters->toggleItem($ctx, $itemIds['C']);
    srbRejects('inactive component rejected from BOM', function () use ($bom, $ctx, $unit, $tag, $savedA, $itemIds) {
        $bom->saveBom($ctx, array('id' => $savedA['bom']['id'], 'version_id' => $savedA['selected_version']['id'], 'bom_code' => $tag . '-A-B', 'bom_name' => $tag . ' A-B', 'output_item_id' => $itemIds['A'], 'output_quantity' => 1, 'output_uom_id' => $unit['id'], 'lines' => array(array('component_item_id' => $itemIds['C'], 'component_quantity' => 1, 'component_uom_id' => $unit['id']))));
    }, 'must be active');
    $masters->toggleItem($ctx, $itemIds['C']);

    $warehouses = new InventoryWarehouseSetupModel($inventory);
    $warehouse = $warehouses->saveWarehouse($ctx, array('warehouse_code' => $tag . '-WH', 'warehouse_name' => $tag . ' Warehouse', 'branch_id' => 1, 'warehouse_type' => 'main', 'status' => 'active'));
    $location = $warehouses->saveLocation($ctx, array('warehouse_id' => $warehouse['id'], 'location_code' => $tag . '-BIN', 'location_name' => $tag . ' Normal Bin', 'structural_type' => 'bin', 'status' => 'active'));
    $stock = new InventoryStockPostingService($inventory);
    $stock->postMovement($ctx, array('item_id' => $itemIds['A'], 'warehouse_id' => $warehouse['id'], 'location_id' => $location['id'], 'quantity' => 10, 'unit_cost' => 5, 'voucher_date' => date('Y-m-d'), 'reference_type' => 'manual_stock_in', 'remarks' => $tag, 'idempotency_key' => $tag . '-IN'), 'stock_in');
    $itemDetail = $masters->getItemDetails($ctx, $itemIds['A']);
    srbCheck(!empty($itemDetail['stock_locations']) && !empty($itemDetail['recent_activity']) && isset($itemDetail['bom_summary']), 'item detail supplies Stock, BOM and Activity drawer data');
    $warehouseDetail = $warehouses->warehouseDetail($ctx, (int) $warehouse['id']);
    srbCheck(isset($warehouseDetail['locations'], $warehouseDetail['stock'], $warehouseDetail['activity']), 'warehouse detail supplies Locations, Stock and Activity drawer data');
    $dropdowns = (new InventoryStockControlModel($inventory))->getDropdowns($ctx);
    $visibleLocationIds = array_map(function ($row) { return (int) $row['id']; }, $dropdowns['locations']);
    srbCheck(in_array((int) $location['id'], $visibleLocationIds, true), 'normal stock-holding location is selectable');
    srbCheck(!in_array((int) $warehouse['system_staging']['receiving_location_id'], $visibleLocationIds, true) && !in_array((int) $warehouse['system_staging']['outbound_location_id'], $visibleLocationIds, true), 'receiving/outbound staging locations are hidden from normal posting');

    $requests = new InventoryRequestsModel();
    $created = $requests->createRequest($ctx, array(
        'request_title' => $tag . ' Stock Request',
        'request_description' => 'Disposable canonical partial-fulfillment validation.',
        'request_type' => 'stock_request',
        'source_module' => 'inventory',
        'target_module' => 'inventory',
        'items' => array(array('item_source_module' => 'inventory', 'item_reference_type' => 'inventory_item', 'item_reference_id' => $itemIds['A'], 'item_code' => $tag . '-A', 'item_name' => $tag . ' Item A', 'unit_id' => $unit['id'], 'unit_name' => substr($tag, 0, 10), 'requested_qty' => 10)),
    ));
    $requestId = (int) $created['id'];
    $details = $requests->getRequestDetails($ctx, $requestId);
    $requestItemId = (int) $details['items'][0]['id'];
    $partial = $requests->issueStock($ctx, $requestId, array('lines' => array(array('request_item_id' => $requestItemId, 'quantity' => 4, 'warehouse_id' => $warehouse['id'], 'location_id' => $location['id']))));
    srbCheck(abs((float) $partial['issued_qty'] - 4) < 0.0001 && $partial['request_status'] === 'partially_fulfilled', 'partial request fulfillment issues requested quantity');
    $completed = $requests->issueStock($ctx, $requestId, array('lines' => array(array('request_item_id' => $requestItemId, 'quantity' => 6, 'warehouse_id' => $warehouse['id'], 'location_id' => $location['id']))));
    srbCheck(abs((float) $completed['issued_qty'] - 6) < 0.0001 && $completed['request_status'] === 'completed', 'remaining request quantity completes request');
    $ledger = $inventory->query("SELECT COUNT(*) AS qty FROM inventory_stock_ledger WHERE brand_id=1 AND reference_type='erp_request' AND reference_id=" . $requestId . " AND movement_type='stock_out'")->fetch_assoc();
    srbCheck((int) $ledger['qty'] === 2, 'partial fulfillments create two canonical linked ledger movements');
    $ledgerRows = (new InventoryStockControlModel($inventory))->getStockLedgerRows($ctx, array('item_id' => $itemIds['A']));
    $requestRows = array_values(array_filter($ledgerRows['rows'], function ($row) use ($requestId) { return (string) ($row['reference_type'] ?? '') === 'erp_request' && (int) ($row['reference_id'] ?? 0) === $requestId; }));
    srbCheck(count($requestRows) === 2 && ($requestRows[0]['movement_type_label'] ?? '') === 'Request Fulfillment' && !empty($requestRows[0]['user_label']), 'ledger exposes friendly request movement and audit user data');
    $balance = $inventory->query('SELECT quantity_on_hand,available_quantity FROM inventory_stock_balances WHERE brand_id=1 AND item_id=' . $itemIds['A'] . ' AND warehouse_id=' . (int) $warehouse['id'] . ' AND location_id=' . (int) $location['id'] . ' LIMIT 1')->fetch_assoc();
    srbCheck(abs((float) $balance['quantity_on_hand']) < 0.0001 && abs((float) $balance['available_quantity']) < 0.0001, 'canonical Stock Out leaves balance reconciled at zero');
    $erpRow = $erp->query('SELECT request_status,fulfillment_status FROM erp_requests WHERE id=' . $requestId . ' AND brand_id=1')->fetch_assoc();
    srbCheck($erpRow['request_status'] === 'completed' && $erpRow['fulfillment_status'] === 'fully_delivered', 'ERP request status and fulfillment status stay synchronized');
} catch (Throwable $e) {
    $fail++;
    echo '[FAIL] unexpected exception: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString() . PHP_EOL;
}

echo "SUMMARY pass={$pass} fail={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
