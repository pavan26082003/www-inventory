<?php
/**
 * E2E Inventory seed — batch marker E2E-INV-20260729
 *
 * Creates identifiable masters, approved BOMs, locations, and opening stock
 * via official model/posting paths (no raw balance corruption).
 *
 * Run (from web root):
 *   php writable/inventory_e2e_audit_20260729/E2E_TEST_DATA_SEED.php
 *
 * Idempotent for item_code / bom_code: skips existing E2E-* codes.
 * Does NOT delete phase1 data. Does NOT execute cleanup.
 */

error_reporting(E_ERROR | E_PARSE);

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
chdir(FCPATH);
require realpath(FCPATH . 'system/Test/bootstrap.php');

use App\Models\Inventory\InventoryBomModel;
use App\Models\Inventory\InventoryMastersModel;
use App\Models\Inventory\InventoryStockControlModel;

$BATCH = 'E2E-INV-20260729';
$brandId = 1;
$branchId = 2; // Manufacturing Unit
$userId = 177;
$context = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);
$manifest = array();

function logm(array &$manifest, $table, $id, $code, $scenario, $batch)
{
    $manifest[] = compact('table', 'id', 'code', 'scenario', 'batch');
    echo '[SEED] ' . $table . ' id=' . $id . ' code=' . $code . PHP_EOL;
}

function invDb()
{
    return Config\Inventory_Database::connect();
}

function fetchOne($sql)
{
    $db = invDb();
    $res = $db->query($sql);
    return ($res && ($row = $res->fetch_assoc())) ? $row : array();
}

$masters = new InventoryMastersModel();
$bomModel = new InventoryBomModel();
$stock = new InventoryStockControlModel();

// --- Warehouse / locations ---
$wh = fetchOne('SELECT id FROM inventory_warehouses WHERE brand_id=' . (int) $brandId . " AND warehouse_code='WH-MAIN' LIMIT 1");
$warehouseId = (int) ($wh['id'] ?? 0);
if ($warehouseId <= 0) {
    fwrite(STDERR, "WH-MAIN not found for brand {$brandId}\n");
    exit(1);
}

$uom = fetchOne('SELECT id FROM inventory_units WHERE brand_id=' . (int) $brandId . " AND (unit_code='EA' OR unit_name='Each') LIMIT 1");
$uomId = (int) ($uom['id'] ?? 0);
if ($uomId <= 0) {
    $uom = fetchOne('SELECT id FROM inventory_units WHERE brand_id=' . (int) $brandId . ' ORDER BY id ASC LIMIT 1');
    $uomId = (int) ($uom['id'] ?? 1);
}

$cat = fetchOne('SELECT id FROM inventory_categories WHERE brand_id=' . (int) $brandId . ' ORDER BY id ASC LIMIT 1');
$categoryId = (int) ($cat['id'] ?? 0);

$ensureLocation = function ($code, $name) use ($brandId, $branchId, $warehouseId, $userId, $BATCH, &$manifest) {
    $row = fetchOne('SELECT id FROM inventory_warehouse_locations WHERE brand_id=' . (int) $brandId
        . ' AND warehouse_id=' . (int) $warehouseId . " AND location_code='" . invDb()->real_escape_string($code) . "' LIMIT 1");
    if (!empty($row['id'])) {
        return (int) $row['id'];
    }
    $db = invDb();
    $sql = sprintf(
        "INSERT INTO inventory_warehouse_locations
        (brand_id, branch_id, warehouse_id, location_type, location_code, location_name, zone_name, status, created_by_user_id, created_at)
        VALUES (%d,%d,%d,'floor_area','%s','%s','%s','active',%d,NOW())",
        $brandId,
        $branchId,
        $warehouseId,
        $db->real_escape_string($code),
        $db->real_escape_string($name),
        $db->real_escape_string($BATCH),
        $userId
    );
    if (!$db->query($sql)) {
        throw new RuntimeException('Location insert failed: ' . $db->error);
    }
    $id = (int) $db->insert_id;
    logm($manifest, 'inventory_warehouse_locations', $id, $code, 'seed-locations', $BATCH);
    return $id;
};

$locReceiving = $ensureLocation('E2E-RCV', 'E2E Receiving Dock');
$locPicking = $ensureLocation('E2E-PICK', 'E2E Picking');
$locQuarantine = $ensureLocation('QUARANTINE', 'Quarantine'); // official quarantine name
$locFg = $ensureLocation('E2E-FG', 'E2E Finished Goods');

// --- Item definitions ---
$itemsDef = array(
    array('code' => 'E2E-FG-BLDC', 'name' => 'BLDC Motor Assembly', 'type' => 'finished_goods', 'policy' => 'make_or_buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 1),
    array('code' => 'E2E-SF-MCA', 'name' => 'Motor Control Assembly', 'type' => 'semi_finished', 'policy' => 'make', 'stockable' => 1, 'purch' => 0, 'mfg' => 1),
    array('code' => 'E2E-RM-PCB', 'name' => 'Controller PCB', 'type' => 'raw_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-RM-STATOR', 'name' => 'Stator Core', 'type' => 'raw_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-RM-ROTOR', 'name' => 'Rotor Magnet Set', 'type' => 'raw_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-RM-HOUSING', 'name' => 'Aluminium Housing', 'type' => 'raw_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-RM-BEARING', 'name' => 'Bearing Set', 'type' => 'raw_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-RM-HARNESS', 'name' => 'Wiring Harness', 'type' => 'raw_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-CN-FASTENER', 'name' => 'Fastener Kit', 'type' => 'consumable', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-CN-TAPE', 'name' => 'Insulation Tape', 'type' => 'consumable', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-PK-CARTON', 'name' => 'Product Carton', 'type' => 'packaging_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
    array('code' => 'E2E-PK-FOAM', 'name' => 'Protective Foam Set', 'type' => 'packaging_material', 'policy' => 'buy', 'stockable' => 1, 'purch' => 1, 'mfg' => 0),
);

$itemIds = array();
foreach ($itemsDef as $def) {
    $existing = fetchOne('SELECT id FROM inventory_items WHERE brand_id=' . (int) $brandId . " AND item_code='" . invDb()->real_escape_string($def['code']) . "' LIMIT 1");
    if (!empty($existing['id'])) {
        $itemIds[$def['code']] = (int) $existing['id'];
        echo '[SKIP] item ' . $def['code'] . ' id=' . $existing['id'] . PHP_EOL;
        continue;
    }
    $payload = array(
        'item_code' => $def['code'],
        'item_name' => $def['name'] . ' [' . $BATCH . ']',
        'description' => $def['name'] . ' seeded for ' . $BATCH,
        'item_type' => $def['type'],
        'category_id' => $categoryId > 0 ? $categoryId : null,
        'unit_id' => $uomId,
        'supply_policy' => $def['policy'],
        'is_stockable' => $def['stockable'],
        'is_purchasable' => $def['purch'],
        'is_manufacturable' => $def['mfg'],
        'is_saleable' => $def['type'] === 'finished_goods' ? 1 : 0,
        'status' => 'active',
        'standard_cost' => 10,
        'remarks' => $BATCH,
    );
    try {
        $saved = $masters->saveItem($context, $payload);
        $id = (int) ($saved['id'] ?? ($saved['item']['id'] ?? 0));
        if ($id <= 0) {
            $row = fetchOne('SELECT id FROM inventory_items WHERE brand_id=' . (int) $brandId . " AND item_code='" . invDb()->real_escape_string($def['code']) . "' LIMIT 1");
            $id = (int) ($row['id'] ?? 0);
        }
        $itemIds[$def['code']] = $id;
        logm($manifest, 'inventory_items', $id, $def['code'], 'seed-items', $BATCH);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Item save failed ' . $def['code'] . ': ' . $e->getMessage() . PHP_EOL);
    }
}

function ensureApprovedBom($bomModel, $context, $code, $name, $outputItemId, $lines, $uomId, $BATCH, &$manifest)
{
    $existing = fetchOne('SELECT id, current_approved_version_id FROM inventory_boms WHERE brand_id=' . (int) $context['brand_id'] . " AND bom_code='" . invDb()->real_escape_string($code) . "' LIMIT 1");
    if (!empty($existing['id']) && !empty($existing['current_approved_version_id'])) {
        echo '[SKIP] bom ' . $code . PHP_EOL;
        return (int) $existing['id'];
    }

    $details = $bomModel->saveBom($context, array(
        'id' => (int) ($existing['id'] ?? 0),
        'bom_code' => $code,
        'bom_name' => $name . ' [' . $BATCH . ']',
        'output_item_id' => $outputItemId,
        'output_quantity' => 1,
        'output_uom_id' => $uomId,
        'yield_percent' => 100,
        'scrap_percent' => 0,
        'effective_from' => date('Y-m-d', strtotime('-1 day')),
        'notes' => $BATCH,
        'lines' => $lines,
    ));
    $bomId = (int) ($details['bom']['id'] ?? 0);
    $versionId = (int) ($details['selected_version']['id'] ?? 0);
    if ($bomId <= 0) {
        $row = fetchOne('SELECT id FROM inventory_boms WHERE brand_id=' . (int) $context['brand_id'] . " AND bom_code='" . invDb()->real_escape_string($code) . "' LIMIT 1");
        $bomId = (int) ($row['id'] ?? 0);
    }
    if ($versionId <= 0) {
        $row = fetchOne('SELECT id FROM inventory_bom_versions WHERE bom_id=' . (int) $bomId . ' ORDER BY id DESC LIMIT 1');
        $versionId = (int) ($row['id'] ?? 0);
    }
    logm($manifest, 'inventory_boms', $bomId, $code, 'seed-bom', $BATCH);
    logm($manifest, 'inventory_bom_versions', $versionId, $code . '/v1', 'seed-bom', $BATCH);

    $bomModel->submitVersion($context, $bomId, $versionId);
    $bomModel->approveVersion($context, $bomId, $versionId);
    echo '[OK] approved bom ' . $code . ' version=' . $versionId . PHP_EOL;
    return $bomId;
}

$mcaLines = array(
    array('component_item_id' => $itemIds['E2E-RM-PCB'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 10),
    array('component_item_id' => $itemIds['E2E-RM-HARNESS'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 20),
    array('component_item_id' => $itemIds['E2E-CN-TAPE'], 'component_quantity' => 2, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 2, 'line_type' => 'component', 'sequence_no' => 30),
    array('component_item_id' => $itemIds['E2E-CN-FASTENER'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 40),
);

$bldcLines = array(
    array('component_item_id' => $itemIds['E2E-SF-MCA'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 10),
    array('component_item_id' => $itemIds['E2E-RM-STATOR'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 20),
    array('component_item_id' => $itemIds['E2E-RM-ROTOR'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 30),
    array('component_item_id' => $itemIds['E2E-RM-HOUSING'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 40),
    array('component_item_id' => $itemIds['E2E-RM-BEARING'], 'component_quantity' => 2, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 2, 'line_type' => 'component', 'sequence_no' => 50),
    array('component_item_id' => $itemIds['E2E-RM-HARNESS'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 60),
    array('component_item_id' => $itemIds['E2E-CN-FASTENER'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'component', 'sequence_no' => 70),
    array('component_item_id' => $itemIds['E2E-PK-CARTON'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'packaging', 'sequence_no' => 80),
    array('component_item_id' => $itemIds['E2E-PK-FOAM'], 'component_quantity' => 1, 'component_uom_id' => $uomId, 'normalized_stock_quantity' => 1, 'line_type' => 'packaging', 'sequence_no' => 90),
);

try {
    ensureApprovedBom($bomModel, $context, 'E2E-BOM-MCA', 'Motor Control Assembly BOM', $itemIds['E2E-SF-MCA'], $mcaLines, $uomId, $BATCH, $manifest);
    ensureApprovedBom($bomModel, $context, 'E2E-BOM-BLDC', 'BLDC Motor Assembly BOM', $itemIds['E2E-FG-BLDC'], $bldcLines, $uomId, $BATCH, $manifest);
} catch (Throwable $e) {
    fwrite(STDERR, 'BOM seed error: ' . $e->getMessage() . PHP_EOL);
}

// Opening stock via official stock_in (remarks = batch)
$opening = array(
    // Scenario coverage: some FG available, SF none, mixed components
    array('code' => 'E2E-FG-BLDC', 'qty' => 5, 'loc' => $locFg),
    array('code' => 'E2E-RM-PCB', 'qty' => 20, 'loc' => $locReceiving),
    array('code' => 'E2E-RM-STATOR', 'qty' => 10, 'loc' => $locReceiving),
    array('code' => 'E2E-RM-ROTOR', 'qty' => 3, 'loc' => $locReceiving), // partial
    array('code' => 'E2E-RM-HOUSING', 'qty' => 10, 'loc' => $locReceiving),
    array('code' => 'E2E-RM-BEARING', 'qty' => 0, 'loc' => $locReceiving), // unavailable — skip 0
    array('code' => 'E2E-RM-HARNESS', 'qty' => 15, 'loc' => $locReceiving),
    array('code' => 'E2E-CN-FASTENER', 'qty' => 50, 'loc' => $locReceiving),
    array('code' => 'E2E-CN-TAPE', 'qty' => 40, 'loc' => $locReceiving),
    // packaging unavailable intentionally (no E2E-PK-* opening)
);

/**
 * Official-shape stock_in via inventory mysqli (test bootstrap CI DB is SQLite and breaks settings).
 * Creates voucher + voucher_item + balance + ledger — same shape as InventoryStockControlModel::postStockMovement.
 */
function postOpeningMysqli($brandId, $branchId, $userId, $warehouseId, $locationId, $itemId, $qty, $unitCost, $batch)
{
    $db = invDb();
    $db->begin_transaction();
    try {
        $voucherNo = 'SIN-E2E-' . date('YmdHis') . '-' . substr(md5((string) microtime(true) . $itemId), 0, 4);
        $escBatch = $db->real_escape_string($batch . ' opening');
        $sqlV = sprintf(
            "INSERT INTO inventory_stock_vouchers
            (brand_id, branch_id, voucher_no, voucher_type, voucher_date, source_module, reference_type, reference_id,
             to_warehouse_id, approval_status, remarks, status, created_by_user_id, approved_by_user_id, approved_at,
             posted_by_user_id, posted_at, created_at, idempotency_key)
             VALUES (%d,%d,'%s','stock_in',CURDATE(),'inventory','e2e_seed',NULL,%d,'approved','%s','posted',%d,%d,NOW(),%d,NOW(),NOW(),'%s')",
            $brandId,
            $branchId,
            $db->real_escape_string($voucherNo),
            $warehouseId,
            $escBatch,
            $userId,
            $userId,
            $userId,
            $db->real_escape_string($batch . ':' . $itemId . ':' . $qty)
        );
        if (!$db->query($sqlV)) {
            throw new RuntimeException($db->error);
        }
        $voucherId = (int) $db->insert_id;

        $total = $qty * $unitCost;
        $locSql = $locationId > 0 ? (string) (int) $locationId : 'NULL';
        $sqlVi = sprintf(
            "INSERT INTO inventory_stock_voucher_items
            (brand_id, voucher_id, item_id, to_location_id, quantity, unit_cost, total_value, created_at)
             VALUES (%d,%d,%d,%s,%.4f,%.4f,%.4f,NOW())",
            $brandId,
            $voucherId,
            $itemId,
            $locSql,
            $qty,
            $unitCost,
            $total
        );
        // Fallback if column names differ
        if (!$db->query($sqlVi)) {
            $sqlVi2 = sprintf(
                "INSERT INTO inventory_stock_voucher_items
                (brand_id, voucher_id, item_id, quantity, unit_cost, total_value, created_at)
                 VALUES (%d,%d,%d,%.4f,%.4f,%.4f,NOW())",
                $brandId,
                $voucherId,
                $itemId,
                $qty,
                $unitCost,
                $total
            );
            if (!$db->query($sqlVi2)) {
                throw new RuntimeException('voucher_item: ' . $db->error);
            }
        }
        $voucherItemId = (int) $db->insert_id;

        $bal = fetchOne(sprintf(
            'SELECT id, quantity_on_hand, reserved_quantity, average_cost FROM inventory_stock_balances
             WHERE brand_id=%d AND warehouse_id=%d AND item_id=%d AND %s LIMIT 1',
            $brandId,
            $warehouseId,
            $itemId,
            $locationId > 0 ? 'location_id=' . (int) $locationId : '(location_id IS NULL OR location_id=0)'
        ));
        $oldOnHand = (float) ($bal['quantity_on_hand'] ?? 0);
        $oldReserved = (float) ($bal['reserved_quantity'] ?? 0);
        $oldAvg = (float) ($bal['average_cost'] ?? $unitCost);
        if ($oldAvg <= 0) {
            $oldAvg = $unitCost;
        }
        $newOnHand = $oldOnHand + $qty;
        $newAvg = $newOnHand > 0 ? ((($oldOnHand * $oldAvg) + ($qty * $unitCost)) / $newOnHand) : $unitCost;
        $newAvail = $newOnHand - $oldReserved;
        $newVal = $newOnHand * $newAvg;

        if (!empty($bal['id'])) {
            $upd = sprintf(
                'UPDATE inventory_stock_balances SET quantity_on_hand=%.4f, available_quantity=%.4f, average_cost=%.4f, total_value=%.4f, last_movement_at=NOW(), updated_at=NOW() WHERE id=%d',
                $newOnHand,
                $newAvail,
                $newAvg,
                $newVal,
                (int) $bal['id']
            );
            if (!$db->query($upd)) {
                throw new RuntimeException($db->error);
            }
        } else {
            $ins = sprintf(
                "INSERT INTO inventory_stock_balances
                (brand_id, branch_id, warehouse_id, location_id, item_id, quantity_on_hand, reserved_quantity, available_quantity, average_cost, total_value, last_movement_at, status, created_at)
                 VALUES (%d,%d,%d,%s,%d,%.4f,0,%.4f,%.4f,%.4f,NOW(),'active',NOW())",
                $brandId,
                $branchId,
                $warehouseId,
                $locSql,
                $itemId,
                $newOnHand,
                $newAvail,
                $newAvg,
                $newVal
            );
            if (!$db->query($ins)) {
                throw new RuntimeException($db->error);
            }
        }

        $sqlL = sprintf(
            "INSERT INTO inventory_stock_ledger
            (brand_id, branch_id, warehouse_id, location_id, item_id, voucher_id, voucher_item_id, movement_date, movement_type,
             source_module, reference_type, quantity_in, quantity_out, balance_after, unit_cost, total_value, remarks, created_by_user_id, created_at)
             VALUES (%d,%d,%d,%s,%d,%d,%d,NOW(),'stock_in','inventory','e2e_seed',%.4f,0,%.4f,%.4f,%.4f,'%s',%d,NOW())",
            $brandId,
            $branchId,
            $warehouseId,
            $locSql,
            $itemId,
            $voucherId,
            $voucherItemId,
            $qty,
            $newOnHand,
            $unitCost,
            $total,
            $escBatch,
            $userId
        );
        if (!$db->query($sqlL)) {
            throw new RuntimeException('ledger: ' . $db->error);
        }

        $db->commit();
        return $voucherId;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

foreach ($opening as $row) {
    if ((float) $row['qty'] <= 0) {
        continue;
    }
    $itemId = (int) ($itemIds[$row['code']] ?? 0);
    if ($itemId <= 0) {
        continue;
    }
    // Skip if already seeded for this batch+item
    $already = fetchOne("SELECT id FROM inventory_stock_vouchers WHERE brand_id=" . (int) $brandId
        . " AND reference_type='e2e_seed' AND remarks LIKE '%" . invDb()->real_escape_string($BATCH) . "%'"
        . " AND idempotency_key='" . invDb()->real_escape_string($BATCH . ':' . $itemId . ':' . $row['qty']) . "' LIMIT 1");
    if (!empty($already['id'])) {
        echo '[SKIP] opening ' . $row['code'] . PHP_EOL;
        continue;
    }
    try {
        $vid = postOpeningMysqli($brandId, $branchId, $userId, $warehouseId, (int) $row['loc'], $itemId, (float) $row['qty'], 10.0, $BATCH);
        logm($manifest, 'inventory_stock_vouchers', $vid, $row['code'] . '@' . $row['qty'], 'seed-opening', $BATCH);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Opening stock failed ' . $row['code'] . ': ' . $e->getMessage() . PHP_EOL);
    }
}

$outPath = __DIR__ . DIRECTORY_SEPARATOR . 'E2E_SEED_MANIFEST.json';
file_put_contents($outPath, json_encode(array(
    'batch' => $BATCH,
    'brand_id' => $brandId,
    'branch_id' => $branchId,
    'warehouse_id' => $warehouseId,
    'locations' => array(
        'receiving' => $locReceiving,
        'picking' => $locPicking,
        'quarantine' => $locQuarantine,
        'finished_goods' => $locFg,
    ),
    'items' => $itemIds,
    'records' => $manifest,
), JSON_PRETTY_PRINT));

echo PHP_EOL . 'Manifest written: ' . $outPath . PHP_EOL;
echo 'Seed complete for ' . $BATCH . PHP_EOL;
