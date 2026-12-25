<?php
/**
 * Artic Fox initial Inventory master-data importer (PHP 7.4).
 * Permanent entry: Inventory/CLI/InitialData/run_import.php
 *
 * Usage:
 *   php Inventory/CLI/InitialData/run_import.php
 *   php Inventory/CLI/InitialData/run_import.php --skip-stock
 *   php Inventory/CLI/InitialData/run_import.php --skip-bom
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '1024M');
set_time_limit(0);

define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

$RUN_ID = 'ARTICFOX-INITIAL-INVENTORY-20260730-31cbd7a2';
$BRAND_ID = 1;
$USER_ID = 177;
$BRANCH_ID = 1;
$WAREHOUSE_ID = 5; // MAIN-WH — defaultWarehouseId() for branch_id=1
$LOCATION_ID = 12; // BIN-A1-01

$WWW = dirname(__DIR__, 3);
define('FCPATH', $WWW . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Inventory\InventoryMastersModel;
use App\Models\Inventory\InventoryItemMasterModel;
use App\Models\Inventory\InventoryBomModel;
use App\Models\Inventory\InventoryTrackingModel;

$EV = FCPATH . 'writable/inventory_initial_data_' . $RUN_ID;
$SRC_PKG = $EV . '/IMPORT_CATALOG_PACKAGING.json';
$SRC_IOT = $EV . '/IMPORT_CATALOG_IOT.json';
$SKIP_STOCK = in_array('--skip-stock', $argv ?? array(), true);
$SKIP_BOM = in_array('--skip-bom', $argv ?? array(), true);

function out($m) { echo '[' . date('H:i:s') . '] ' . $m . PHP_EOL; }
function jwrite($p, $d) { file_put_contents($p, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); }

if (!is_file($SRC_PKG) || !is_file($SRC_IOT)) {
    fwrite(STDERR, "Catalog JSON missing under {$EV}\n");
    exit(2);
}

$pkg = json_decode(file_get_contents($SRC_PKG), true);
$iot = json_decode(file_get_contents($SRC_IOT), true);
if (!is_array($pkg) || !is_array($iot)) {
    fwrite(STDERR, "Invalid catalog JSON\n");
    exit(2);
}

$ctx = array('brand_id' => $BRAND_ID, 'user_id' => $USER_ID, 'branch_id' => $BRANCH_ID);
$masters = new InventoryMastersModel();
$ext = new InventoryItemMasterModel();
$bomModel = new InventoryBomModel();
$track = new InventoryTrackingModel();
$db = \Config\Inventory_Database::connect();

$manifest = array(
    'run_id' => $RUN_ID,
    'fixture_note' => 'Local development integration fixture — not externally issued legal documents.',
    'started_at' => date('c'),
    'ids' => array(
        'categories' => array(),
        'attributes' => array(),
        'templates' => array(),
        'families' => array(),
        'items' => array(),
        'boms' => array(),
        'opening_stock' => array(),
        'batches' => array(),
        'serials' => array(),
        'units' => array(),
        'reorder_rules' => array(),
    ),
    'counts' => array(),
    'errors' => array(),
);

// ---------------------------------------------------------------------------
// Pre-flight
// ---------------------------------------------------------------------------
$pre = array();
foreach (array('inventory_items','inventory_categories','inventory_item_templates','inventory_item_attributes','inventory_product_families','inventory_boms','inventory_stock_balances','inventory_warehouses','inventory_units','inventory_settings') as $t) {
    $r = $db->query("SELECT COUNT(*) c FROM `{$t}` WHERE brand_id={$BRAND_ID}");
    $pre[$t] = (int) $r->fetch_assoc()['c'];
}
if ($pre['inventory_items'] > 0 || $pre['inventory_categories'] > 0) {
    jwrite($EV . '/PRE_IMPORT_COUNTS.json', array('brand_id' => $BRAND_ID, 'tables' => $pre, 'stop' => true));
    fwrite(STDERR, "Unrelated Inventory business data present — stopping per policy.\n");
    exit(3);
}
jwrite($EV . '/PRE_IMPORT_COUNTS.json', array('brand_id' => $BRAND_ID, 'tables' => $pre, 'environment' => 'development', 'user_id' => $USER_ID));
out('Pre-flight clean state OK');

// Ensure LTR UOM
$uomMap = array();
$ures = $db->query("SELECT id, unit_short_name FROM inventory_units WHERE brand_id={$BRAND_ID}");
while ($u = $ures->fetch_assoc()) {
    $uomMap[strtoupper($u['unit_short_name'])] = (int) $u['id'];
}
if (!isset($uomMap['LTR'])) {
    $saved = $masters->saveUnit($ctx, array(
        'unit_name' => 'Litre',
        'unit_short_name' => 'LTR',
        'decimal_allowed' => 1,
        'status' => 'active',
    ));
    $uomMap['LTR'] = (int) $saved['id'];
    $manifest['ids']['units'][] = $uomMap['LTR'];
    out('Created UOM LTR id=' . $uomMap['LTR']);
}

function ensureCategory(InventoryMastersModel $masters, array $ctx, array &$cache, array &$manifest, array $path, array $defaults = array())
{
    $parentId = 0;
    $codeParts = array();
    foreach ($path as $i => $name) {
        $codeParts[] = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $name));
        $code = 'CAT-' . implode('-', $codeParts);
        $code = substr($code, 0, 80);
        $key = strtolower($code);
        if (isset($cache[$key])) {
            $parentId = $cache[$key];
            continue;
        }
        $payload = array(
            'category_code' => $code,
            'category_name' => $name,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'description' => $name . ' category for Artic Fox Inventory.',
            'status' => 'active',
            'sort_order' => ($i + 1) * 10,
        );
        if ($i === count($path) - 1 && $defaults) {
            $payload = array_merge($payload, $defaults);
        }
        $saved = $masters->saveCategory($ctx, $payload);
        $id = (int) $saved['id'];
        $cache[$key] = $id;
        $manifest['ids']['categories'][$code] = $id;
        $parentId = $id;
    }
    return $parentId;
}

function ensureAttribute(InventoryItemMasterModel $ext, array $ctx, array &$cache, array &$manifest, $name, array $extra = array())
{
    $code = strtoupper(preg_replace('/[^A-Z0-9]+/i', '_', $name));
    if (isset($cache[$code])) {
        return $cache[$code];
    }
    $payload = array_merge(array(
        'attribute_code' => $code,
        'attribute_name' => $name,
        'data_type' => 'text',
        'input_type' => 'text',
        'is_required' => 0,
        'is_filterable' => 1,
        'is_searchable' => 1,
        'is_variant_dimension' => 0,
        'status' => 'active',
    ), $extra);
    $saved = $ext->saveAttribute($ctx, $payload);
    $id = (int) $saved['id'];
    $cache[$code] = $id;
    $manifest['ids']['attributes'][$code] = $id;
    return $id;
}

function ensureTemplate(InventoryItemMasterModel $ext, array $ctx, array &$cache, array &$manifest, $code, $name, array $attrIds, array $categoryIds, array $defaults = array())
{
    if (isset($cache[$code])) {
        return $cache[$code];
    }
    $attributes = array();
    $sort = 10;
    foreach ($attrIds as $aid => $meta) {
        if (is_int($aid)) {
            $attributes[] = array(
                'attribute_id' => $aid,
                'is_required' => 0,
                'is_variant_dimension' => !empty($meta['variant']) ? 1 : 0,
                'inheritance_mode' => 'item_override',
                'sort_order' => $sort,
            );
        } else {
            $attributes[] = array(
                'attribute_id' => (int) $meta,
                'is_required' => 0,
                'is_variant_dimension' => 0,
                'inheritance_mode' => 'item_override',
                'sort_order' => $sort,
            );
        }
        $sort += 10;
    }
    // normalize attrIds if list of ints
    if ($attrIds && array_keys($attrIds) === range(0, count($attrIds) - 1) && is_int($attrIds[0])) {
        $attributes = array();
        $sort = 10;
        foreach ($attrIds as $aid) {
            $attributes[] = array(
                'attribute_id' => (int) $aid,
                'is_required' => 0,
                'is_variant_dimension' => 0,
                'inheritance_mode' => 'item_override',
                'sort_order' => $sort,
            );
            $sort += 10;
        }
    }

    $payload = array_merge(array(
        'template_code' => $code,
        'template_name' => $name,
        'description' => $name . ' — Artic Fox item template.',
        'status' => 'active',
        'attributes' => $attributes,
        'category_ids' => $categoryIds,
    ), $defaults);
    $saved = $ext->saveTemplate($ctx, $payload);
    $id = (int) $saved['id'];
    $cache[$code] = $id;
    $manifest['ids']['templates'][$code] = $id;
    return $id;
}

function ensureFamily(InventoryItemMasterModel $ext, array $ctx, array &$cache, array &$manifest, $code, $name, $templateId)
{
    if (isset($cache[$code])) {
        return $cache[$code];
    }
    $saved = $ext->saveFamily($ctx, array(
        'family_code' => $code,
        'family_name' => $name,
        'description' => $name,
        'default_template_id' => $templateId > 0 ? $templateId : null,
        'status' => 'active',
    ));
    $id = (int) $saved['id'];
    $cache[$code] = $id;
    $manifest['ids']['families'][$code] = $id;
    return $id;
}

function findItemId(\mysqli $db, $brandId, $code)
{
    $code = $db->real_escape_string($code);
    $r = $db->query("SELECT id FROM inventory_items WHERE brand_id={$brandId} AND item_code='{$code}' LIMIT 1");
    $row = $r ? $r->fetch_assoc() : null;
    return $row ? (int) $row['id'] : 0;
}

function attrPayload(array $attrCache, array $attrs)
{
    $out = array();
    foreach ($attrs as $name => $val) {
        if ($val === null || $val === '') {
            continue;
        }
        $code = strtoupper(preg_replace('/[^A-Z0-9]+/i', '_', $name));
        if (!isset($attrCache[$code])) {
            continue;
        }
        $out[] = array('attribute_id' => $attrCache[$code], 'attribute_value' => (string) $val);
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Categories
// ---------------------------------------------------------------------------
out('Creating categories...');
$catCache = array();
$packagingLeafDefaults = array(
    'default_item_type' => 'finished_goods',
    'default_supply_policy' => 'make_or_buy',
    'default_is_stockable' => 1,
    'default_is_purchasable' => 1,
    'default_is_saleable' => 1,
    'default_is_manufacturable' => 1,
    'default_unit_id' => $uomMap['PCS'],
);

$catJewellery = ensureCategory($masters, $ctx, $catCache, $manifest, array('Jewellery Packaging'));
$catBoxes = ensureCategory($masters, $ctx, $catCache, $manifest, array('Jewellery Packaging', 'Finished Jewellery Boxes'), $packagingLeafDefaults);
$catPl = ensureCategory($masters, $ctx, $catCache, $manifest, array('Jewellery Packaging', 'PL Containers'));
$catPlWf = ensureCategory($masters, $ctx, $catCache, $manifest, array('Jewellery Packaging', 'PL Containers', 'With Fabric'), array(
    'default_item_type' => 'semi_finished', 'default_supply_policy' => 'make_or_buy',
    'default_is_stockable' => 1, 'default_is_purchasable' => 1, 'default_is_manufacturable' => 1, 'default_unit_id' => $uomMap['PCS'],
));
$catPlNf = ensureCategory($masters, $ctx, $catCache, $manifest, array('Jewellery Packaging', 'PL Containers', 'Without Fabric'), array(
    'default_item_type' => 'semi_finished', 'default_supply_policy' => 'make_or_buy',
    'default_is_stockable' => 1, 'default_is_purchasable' => 1, 'default_is_manufacturable' => 1, 'default_unit_id' => $uomMap['PCS'],
));
$catRmRoot = ensureCategory($masters, $ctx, $catCache, $manifest, array('Jewellery Packaging', 'Packaging Raw Materials'));
foreach (array('Cloth and Fabric', 'Foam Sheets', 'Adhesives', 'Threads', 'Paper and Board', 'Labels', 'Hardware and Fittings') as $rmLeaf) {
    ensureCategory($masters, $ctx, $catCache, $manifest, array('Jewellery Packaging', 'Packaging Raw Materials', $rmLeaf), array(
        'default_item_type' => 'raw_material', 'default_supply_policy' => 'buy',
        'default_is_stockable' => 1, 'default_is_purchasable' => 1, 'default_is_manufacturable' => 0, 'default_unit_id' => $uomMap['PCS'],
    ));
}

$iotTree = array(
    array('IoT and Electronics'),
    array('IoT and Electronics', 'Finished Devices'),
    array('IoT and Electronics', 'Finished Devices', 'Gateways'),
    array('IoT and Electronics', 'Finished Devices', 'Sensor Nodes'),
    array('IoT and Electronics', 'Finished Devices', 'Asset Tracking'),
    array('IoT and Electronics', 'Finished Devices', 'Energy Monitoring'),
    array('IoT and Electronics', 'Finished Devices', 'Access Control'),
    array('IoT and Electronics', 'Electronic Assemblies'),
    array('IoT and Electronics', 'Electronic Assemblies', 'PCB Assemblies'),
    array('IoT and Electronics', 'Electronic Assemblies', 'Harness Assemblies'),
    array('IoT and Electronics', 'Electronic Assemblies', 'Enclosure Assemblies'),
    array('IoT and Electronics', 'Electronic Components'),
    array('IoT and Electronics', 'Electronic Components', 'Microcontrollers'),
    array('IoT and Electronics', 'Electronic Components', 'Communication Modules'),
    array('IoT and Electronics', 'Electronic Components', 'Sensors'),
    array('IoT and Electronics', 'Electronic Components', 'Power Components'),
    array('IoT and Electronics', 'Electronic Components', 'Connectors'),
    array('IoT and Electronics', 'Electronic Components', 'Antennas'),
    array('IoT and Electronics', 'Electronic Components', 'Bare PCBs'),
    array('IoT and Electronics', 'Mechanical Components'),
    array('IoT and Electronics', 'Mechanical Components', 'Enclosures'),
    array('IoT and Electronics', 'Mechanical Components', 'Gaskets'),
    array('IoT and Electronics', 'Mechanical Components', 'Fasteners'),
    array('IoT and Electronics', 'Mechanical Components', 'Mounting Hardware'),
    array('IoT and Electronics', 'Batteries and Power'),
    array('IoT and Electronics', 'Production Consumables'),
    array('IoT and Electronics', 'Product Packaging'),
    array('IoT and Electronics', 'Service Spares'),
);
foreach ($iotTree as $path) {
    ensureCategory($masters, $ctx, $catCache, $manifest, $path);
}
out('Categories: ' . count($manifest['ids']['categories']));

// ---------------------------------------------------------------------------
// Attributes
// ---------------------------------------------------------------------------
out('Creating attributes...');
$attrCache = array();
$packagingAttrNames = array(
    'Design / Finish', 'Series', 'Value Range', 'Product Size', 'Box Type',
    'Fabric Status', 'Container Variant', 'Material Group', 'Material Variant', 'Colour',
);
$iotAttrNames = array(
    'Manufacturer', 'Manufacturer Part Number', 'Model', 'Product Revision', 'Hardware Revision',
    'Communication Protocol', 'Wireless Technology', 'Frequency Band', 'Cellular Technology',
    'Sensor Type', 'Measurement Range', 'Supply Voltage', 'Operating Current', 'Power Rating',
    'Battery Chemistry', 'Battery Capacity', 'Connector Type', 'Interface', 'Antenna Type',
    'IP Rating', 'Enclosure Material', 'Mounting Type', 'Operating Temperature', 'Storage Temperature',
    'PCB Layer Count', 'Firmware Compatibility', 'Calibration Required', 'Country of Origin', 'Colour',
);
foreach (array_merge($packagingAttrNames, $iotAttrNames) as $an) {
    ensureAttribute($ext, $ctx, $attrCache, $manifest, $an);
}
out('Attributes: ' . count($manifest['ids']['attributes']));

// ---------------------------------------------------------------------------
// Templates
// ---------------------------------------------------------------------------
out('Creating templates...');
$tplCache = array();
$pkgAttrIds = array();
foreach ($packagingAttrNames as $an) {
    $pkgAttrIds[] = $attrCache[strtoupper(preg_replace('/[^A-Z0-9]+/i', '_', $an))];
}
$iotAttrIds = array();
foreach ($iotAttrNames as $an) {
    $iotAttrIds[] = $attrCache[strtoupper(preg_replace('/[^A-Z0-9]+/i', '_', $an))];
}

$tplBox = ensureTemplate($ext, $ctx, $tplCache, $manifest, 'TPL-PKG-BOX', 'Jewellery Packaging Box', $pkgAttrIds, array($catBoxes), array(
    'default_item_type' => 'finished_goods', 'default_supply_policy' => 'make_or_buy',
    'default_is_stockable' => 1, 'default_is_purchasable' => 1, 'default_is_saleable' => 1, 'default_is_manufacturable' => 1,
));
$tplPl = ensureTemplate($ext, $ctx, $tplCache, $manifest, 'TPL-PKG-PLC', 'PL Container', $pkgAttrIds, array($catPlWf, $catPlNf), array(
    'default_item_type' => 'semi_finished', 'default_supply_policy' => 'make_or_buy',
    'default_is_stockable' => 1, 'default_is_purchasable' => 1, 'default_is_manufacturable' => 1,
));
$tplRm = ensureTemplate($ext, $ctx, $tplCache, $manifest, 'TPL-PKG-RM', 'Packaging Raw Material', $pkgAttrIds, array($catRmRoot), array(
    'default_item_type' => 'raw_material', 'default_supply_policy' => 'buy',
    'default_is_stockable' => 1, 'default_is_purchasable' => 1, 'default_is_manufacturable' => 0,
));
$tplIotFg = ensureTemplate($ext, $ctx, $tplCache, $manifest, 'TPL-IOT-FG', 'IoT Finished Device', $iotAttrIds, array($catCache['cat-iot-and-electronics-finished-devices'] ?? reset($catCache)), array(
    'default_item_type' => 'finished_goods', 'default_supply_policy' => 'make_or_buy',
    'default_is_stockable' => 1, 'default_is_purchasable' => 1, 'default_is_saleable' => 1, 'default_is_manufacturable' => 1,
));
$tplIotComp = ensureTemplate($ext, $ctx, $tplCache, $manifest, 'TPL-IOT-COMP', 'IoT Component', $iotAttrIds, array(), array(
    'default_item_type' => 'raw_material', 'default_supply_policy' => 'buy',
    'default_is_stockable' => 1, 'default_is_purchasable' => 1,
));

// Fix IoT FG template categories — use gateway category as representative set
$iotFgCatIds = array();
foreach ($catCache as $k => $id) {
    if (strpos($k, 'cat-iot-and-electronics-finished-devices') === 0) {
        $iotFgCatIds[] = $id;
    }
}
if ($iotFgCatIds) {
    $ext->saveTemplate($ctx, array(
        'id' => $tplIotFg,
        'template_code' => 'TPL-IOT-FG',
        'template_name' => 'IoT Finished Device',
        'description' => 'IoT Finished Device — Artic Fox item template.',
        'status' => 'active',
        'attributes' => array_map(function ($aid) { static $s = 10; $row = array('attribute_id' => $aid, 'is_required' => 0, 'is_variant_dimension' => 0, 'inheritance_mode' => 'item_override', 'sort_order' => $s); $s += 10; return $row; }, $iotAttrIds),
        'category_ids' => $iotFgCatIds,
        'default_item_type' => 'finished_goods',
        'default_supply_policy' => 'make_or_buy',
        'default_is_stockable' => 1,
        'default_is_purchasable' => 1,
        'default_is_saleable' => 1,
        'default_is_manufacturable' => 1,
    ));
}
out('Templates ready');

// Families
$famCache = array();
foreach (array(
    array('FAM-BX-ECO', 'Jewellery Boxes — ECO', $tplBox),
    array('FAM-BX-PRM', 'Jewellery Boxes — PREMIUM', $tplBox),
    array('FAM-BX-IND', 'Jewellery Boxes — IND', $tplBox),
    array('FAM-BX-KK', 'Jewellery Boxes — K K', $tplBox),
    array('FAM-BX-GEN', 'Jewellery Boxes — General', $tplBox),
    array('FAM-PLC-WF', 'PL Containers — With Fabric', $tplPl),
    array('FAM-PLC-NF', 'PL Containers — Without Fabric', $tplPl),
    array('FAM-IOT-GW', 'IoT Gateways', $tplIotFg),
    array('FAM-IOT-TAG', 'IoT Asset Tags', $tplIotFg),
    array('FAM-IOT-SEN', 'IoT Sensor Nodes', $tplIotFg),
    array('FAM-IOT-EM', 'IoT Energy Monitors', $tplIotFg),
    array('FAM-IOT-WL', 'IoT Water Leak Nodes', $tplIotFg),
    array('FAM-IOT-AC', 'IoT Access Controllers', $tplIotFg),
    array('FAM-IOT-CGW', 'IoT Cellular Gateways', $tplIotFg),
    array('FAM-IOT-RT', 'IoT Runtime Sensors', $tplIotFg),
) as $f) {
    ensureFamily($ext, $ctx, $famCache, $manifest, $f[0], $f[1], $f[2]);
}
out('Families: ' . count($manifest['ids']['families']));

// ---------------------------------------------------------------------------
// Item import helper
// ---------------------------------------------------------------------------
function importItem(InventoryMastersModel $masters, \mysqli $db, array $ctx, array $uomMap, array $catCache, array $attrCache, array $tplByDataset, array $famCache, array &$manifest, array $row)
{
    $code = $row['item_code'];
    $existing = findItemId($db, (int) $ctx['brand_id'], $code);
    if ($existing > 0) {
        $manifest['ids']['items'][$code] = $existing;
        return $existing;
    }

    $uom = strtoupper($row['uom'] ?? 'PCS');
    if (!isset($uomMap[$uom])) {
        throw new RuntimeException('Missing UOM ' . $uom . ' for ' . $code);
    }

    $path = $row['category_path'] ?? array();
    $codeParts = array();
    $catId = 0;
    foreach ($path as $name) {
        $codeParts[] = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $name));
        $ck = strtolower('CAT-' . implode('-', $codeParts));
        // cache keys are lowercased full code from ensureCategory
        $ck2 = strtolower('cat-' . implode('-', $codeParts));
        if (isset($catCache[$ck])) {
            $catId = $catCache[$ck];
        } elseif (isset($catCache[$ck2])) {
            $catId = $catCache[$ck2];
        } else {
            // try progressive match from catalog keys
            foreach ($catCache as $k => $id) {
                if (substr($k, -strlen(strtolower(end($codeParts)))) === strtolower(end($codeParts)) || $k === $ck || $k === $ck2) {
                    // prefer exact
                }
            }
            $want = strtolower('cat-' . implode('-', array_map(function ($n) {
                return strtolower(preg_replace('/[^a-z0-9]+/i', '-', $n));
            }, $path)));
            // rebuild how ensureCategory stores: CAT-Jewellery-Packaging style lowercased
            $parts = array();
            foreach ($path as $n) {
                $parts[] = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $n));
            }
            $wantKey = strtolower('CAT-' . implode('-', $parts));
            if (isset($catCache[$wantKey])) {
                $catId = $catCache[$wantKey];
            }
        }
    }
    // Final category resolve
    $parts = array();
    foreach ($path as $n) {
        $parts[] = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $n));
        $wantKey = strtolower('CAT-' . implode('-', $parts));
        if (isset($catCache[$wantKey])) {
            $catId = $catCache[$wantKey];
        }
    }

    $dataset = $row['dataset'] ?? '';
    $templateId = 0;
    if ($dataset === 'packaging_box') {
        $templateId = $tplByDataset['box'];
    } elseif ($dataset === 'pl_container') {
        $templateId = $tplByDataset['pl'];
    } elseif ($dataset === 'packaging_rm') {
        $templateId = $tplByDataset['rm'];
    } elseif (!empty($row['serial_tracking_enabled'])) {
        $templateId = $tplByDataset['iot_fg'];
    } else {
        $templateId = $tplByDataset['iot_comp'];
    }

    $familyId = 0;
    if (!empty($row['family_code']) && isset($famCache[$row['family_code']])) {
        $familyId = $famCache[$row['family_code']];
    }

    $payload = array(
        'item_code' => $code,
        'sku' => $row['sku'] ?? $code,
        'item_name' => $row['item_name'],
        'description' => $row['description'] ?? ($row['item_name'] . ' — Artic Fox operational item.'),
        'item_type' => $row['item_type'],
        'supply_policy' => $row['supply_policy'] ?? 'buy',
        'category_id' => $catId,
        'template_id' => $templateId,
        'product_family_id' => $familyId > 0 ? $familyId : null,
        'unit_id' => $uomMap[$uom],
        'status' => 'active',
        'standard_cost' => $row['standard_cost'] ?? 0,
        'standard_selling_price' => $row['standard_selling_price'] ?? 0,
        'reorder_level' => $row['reorder_level'] ?? max(5, (int) (($row['opening_qty'] ?? 20) * 0.2)),
        'minimum_order_quantity' => $row['minimum_order_quantity'] ?? 1,
        'maximum_stock_level' => $row['maximum_stock_level'] ?? max(100, (int) (($row['opening_qty'] ?? 50) * 3)),
        'lead_time_days' => $row['lead_time_days'] ?? 14,
        'safety_stock' => $row['safety_stock'] ?? max(2, (int) (($row['opening_qty'] ?? 20) * 0.1)),
        'order_multiple' => $row['order_multiple'] ?? 1,
        'batch_tracking_enabled' => !empty($row['batch_tracking_enabled']) ? 1 : 0,
        'serial_tracking_enabled' => !empty($row['serial_tracking_enabled']) ? 1 : 0,
        'expiry_tracking_enabled' => !empty($row['expiry_tracking_enabled']) ? 1 : 0,
        'warranty_tracking_enabled' => !empty($row['warranty_tracking_enabled']) ? 1 : 0,
        'valuation_method' => 'weighted_average',
        'is_stockable' => isset($row['is_stockable']) ? (int) $row['is_stockable'] : 1,
        'is_purchasable' => isset($row['is_purchasable']) ? (int) $row['is_purchasable'] : 1,
        'is_saleable' => isset($row['is_saleable']) ? (int) $row['is_saleable'] : 0,
        'is_manufacturable' => isset($row['is_manufacturable']) ? (int) $row['is_manufacturable'] : 0,
        'is_returnable' => isset($row['is_returnable']) ? (int) $row['is_returnable'] : 1,
        'is_qc_required' => isset($row['is_qc_required']) ? (int) $row['is_qc_required'] : 0,
        'barcode_value' => $row['barcode_value'] ?? ('BC' . preg_replace('/[^A-Z0-9]/', '', strtoupper($code))),
        'hsn_code' => $row['hsn_code'] ?? null,
        'tax_category' => $row['tax_category'] ?? null,
        'attribute_values' => attrPayload($attrCache, $row['attrs'] ?? array()),
    );
    if (!empty($row['dims'])) {
        $payload['length_cm'] = $row['dims']['length_cm'] ?? null;
        $payload['width_cm'] = $row['dims']['width_cm'] ?? null;
        $payload['height_cm'] = $row['dims']['height_cm'] ?? null;
        $payload['weight_kg'] = $row['dims']['weight_kg'] ?? null;
    }

    // If family forces different template, prefer family template
    $saved = $masters->saveItem($ctx, $payload);
    $id = (int) $saved['id'];
    $manifest['ids']['items'][$code] = $id;
    return $id;
}

$tplByDataset = array(
    'box' => $tplBox,
    'pl' => $tplPl,
    'rm' => $tplRm,
    'iot_fg' => $tplIotFg,
    'iot_comp' => $tplIotComp,
);

// Map RM category paths to created leaves
function mapRmCategoryPath(array $row)
{
    $g = strtoupper($row['material_group'] ?? '');
    if (strpos($g, 'FOAM') !== false && strpos($g, 'CLOTH') === false) {
        return array('Jewellery Packaging', 'Packaging Raw Materials', 'Foam Sheets');
    }
    if (strpos($g, 'THREAD') !== false) {
        return array('Jewellery Packaging', 'Packaging Raw Materials', 'Threads');
    }
    if (strpos($g, 'GLUE') !== false) {
        return array('Jewellery Packaging', 'Packaging Raw Materials', 'Adhesives');
    }
    return array('Jewellery Packaging', 'Packaging Raw Materials', 'Cloth and Fabric');
}

out('Importing packaging boxes...');
$n = 0;
foreach ($pkg['packaging_boxes'] as $row) {
    try {
        importItem($masters, $db, $ctx, $uomMap, $catCache, $attrCache, $tplByDataset, $famCache, $manifest, $row);
        $n++;
        if ($n % 50 === 0) {
            out("  boxes {$n}/" . count($pkg['packaging_boxes']));
        }
    } catch (Throwable $e) {
        $manifest['errors'][] = array('item' => $row['item_code'], 'error' => $e->getMessage());
        out('ERR ' . $row['item_code'] . ': ' . $e->getMessage());
    }
}
out("Boxes imported: {$n}");

out('Importing PL containers...');
foreach (array_merge($pkg['pl_with_fabric'], $pkg['pl_without_fabric']) as $row) {
    try {
        importItem($masters, $db, $ctx, $uomMap, $catCache, $attrCache, $tplByDataset, $famCache, $manifest, $row);
    } catch (Throwable $e) {
        $manifest['errors'][] = array('item' => $row['item_code'], 'error' => $e->getMessage());
        out('ERR ' . $row['item_code'] . ': ' . $e->getMessage());
    }
}

out('Importing packaging RM...');
foreach ($pkg['packaging_raw_materials'] as $row) {
    $row['category_path'] = mapRmCategoryPath($row);
    try {
        importItem($masters, $db, $ctx, $uomMap, $catCache, $attrCache, $tplByDataset, $famCache, $manifest, $row);
    } catch (Throwable $e) {
        $manifest['errors'][] = array('item' => $row['item_code'], 'error' => $e->getMessage());
        out('ERR ' . $row['item_code'] . ': ' . $e->getMessage());
    }
}

out('Importing IoT catalog...');
foreach (array('finished', 'assemblies', 'components', 'consumables') as $bucket) {
    foreach ($iot[$bucket] as $row) {
        if ($bucket === 'finished') {
            $row['dataset'] = 'iot_fg';
        }
        try {
            importItem($masters, $db, $ctx, $uomMap, $catCache, $attrCache, $tplByDataset, $famCache, $manifest, $row);
        } catch (Throwable $e) {
            $manifest['errors'][] = array('item' => $row['item_code'], 'error' => $e->getMessage());
            out('ERR ' . $row['item_code'] . ': ' . $e->getMessage());
        }
    }
}
out('Items total mapped: ' . count($manifest['ids']['items']));

// Reorder rules for a sample of high-movers
out('Creating reorder rules...');
$rr = 0;
foreach (array_slice($pkg['packaging_boxes'], 0, 20) as $row) {
    $itemId = $manifest['ids']['items'][$row['item_code']] ?? 0;
    if ($itemId <= 0) {
        continue;
    }
    $db->query("INSERT INTO inventory_reorder_rules (brand_id, warehouse_id, item_id, minimum_qty, reorder_level, maximum_qty, minimum_order_qty, lead_time_days, status, created_by_user_id, created_at)
        VALUES ({$BRAND_ID}, {$WAREHOUSE_ID}, {$itemId}, 10, 25, 500, 50, 14, 'active', {$USER_ID}, NOW())");
    $rr++;
}
foreach ($iot['finished'] as $row) {
    $itemId = $manifest['ids']['items'][$row['item_code']] ?? 0;
    if ($itemId <= 0) {
        continue;
    }
    $db->query("INSERT INTO inventory_reorder_rules (brand_id, warehouse_id, item_id, minimum_qty, reorder_level, maximum_qty, minimum_order_qty, lead_time_days, status, created_by_user_id, created_at)
        VALUES ({$BRAND_ID}, {$WAREHOUSE_ID}, {$itemId}, 2, 5, 50, 2, 21, 'active', {$USER_ID}, NOW())");
    $rr++;
}
$manifest['counts']['reorder_rules'] = $rr;

// ---------------------------------------------------------------------------
// BOMs
// ---------------------------------------------------------------------------
if (!$SKIP_BOM) {
    out('Creating BOMs...');
    // Packaging BOM: first ECO box + cloth/foam components
    $boxCode = null;
    foreach ($pkg['packaging_boxes'] as $row) {
        if (($row['series'] ?? '') === 'ECO' && isset($manifest['ids']['items'][$row['item_code']])) {
            $boxCode = $row['item_code'];
            break;
        }
    }
    $plCode = $pkg['pl_with_fabric'][0]['item_code'] ?? null;
    $rmCodes = array_column($pkg['packaging_raw_materials'], 'item_code');

    $extraBoms = array();
    if ($boxCode && count($rmCodes) >= 2) {
        $extraBoms[] = array(
            'bom_code' => 'BOM-PKG-BX-ECO-0001',
            'bom_name' => 'Jewellery Box Assembly — ECO',
            'output_item_code' => $boxCode,
            'lines' => array(
                array($rmCodes[0], 0.35),
                array($rmCodes[min(3, count($rmCodes) - 1)], 1),
                array($rmCodes[min(4, count($rmCodes) - 1)], 0.05),
            ),
        );
    }
    if ($plCode && count($rmCodes) >= 2) {
        $extraBoms[] = array(
            'bom_code' => 'BOM-PLC-WF-0001',
            'bom_name' => 'PL Container With Fabric Assembly',
            'output_item_code' => $plCode,
            'lines' => array(
                array($rmCodes[0], 0.25),
                array($rmCodes[min(1, count($rmCodes) - 1)], 0.25),
                array($rmCodes[min(7, count($rmCodes) - 1)], 1),
            ),
        );
    }

    $allBoms = array_merge($iot['boms'], $extraBoms);
    foreach ($allBoms as $bom) {
        try {
            $outId = $manifest['ids']['items'][$bom['output_item_code']] ?? findItemId($db, $BRAND_ID, $bom['output_item_code']);
            if ($outId <= 0) {
                throw new RuntimeException('Missing output item ' . $bom['output_item_code']);
            }
            // ensure manufacturable
            $db->query("UPDATE inventory_items SET is_manufacturable=1, supply_policy='make_or_buy' WHERE id={$outId} AND brand_id={$BRAND_ID}");

            $lines = array();
            $seq = 10;
            foreach ($bom['lines'] as $ln) {
                $compCode = is_array($ln) ? $ln[0] : $ln[0];
                $qty = is_array($ln) ? (float) $ln[1] : 1;
                $compId = $manifest['ids']['items'][$compCode] ?? findItemId($db, $BRAND_ID, $compCode);
                if ($compId <= 0) {
                    throw new RuntimeException('Missing component ' . $compCode);
                }
                $lines[] = array(
                    'component_item_id' => $compId,
                    'component_quantity' => $qty,
                    'line_type' => 'component',
                    'sequence_no' => $seq,
                );
                $seq += 10;
            }

            $saved = $bomModel->saveBom($ctx, array(
                'bom_code' => $bom['bom_code'],
                'bom_name' => $bom['bom_name'],
                'output_item_id' => $outId,
                'output_quantity' => 1,
                'yield_percent' => 100,
                'notes' => 'Artic Fox approved production BOM. Technical run ' . $RUN_ID,
                'lines' => $lines,
            ));
            $bomId = (int) ($saved['id'] ?? $saved['bom_id'] ?? 0);
            if ($bomId <= 0) {
                // fetch
                $r = $db->query("SELECT id, current_approved_version_id FROM inventory_boms WHERE brand_id={$BRAND_ID} AND bom_code='" . $db->real_escape_string($bom['bom_code']) . "' LIMIT 1");
                $br = $r->fetch_assoc();
                $bomId = (int) ($br['id'] ?? 0);
            }
            $vr = $db->query("SELECT id, status FROM inventory_bom_versions WHERE brand_id={$BRAND_ID} AND bom_id={$bomId} ORDER BY id DESC LIMIT 1");
            $ver = $vr->fetch_assoc();
            $versionId = (int) ($ver['id'] ?? 0);
            if ($versionId > 0 && ($ver['status'] ?? '') === 'draft') {
                $bomModel->submitVersion($ctx, $bomId, $versionId);
                $bomModel->approveVersion($ctx, $bomId, $versionId);
            } elseif ($versionId > 0 && ($ver['status'] ?? '') === 'under_review') {
                $bomModel->approveVersion($ctx, $bomId, $versionId);
            }
            $manifest['ids']['boms'][$bom['bom_code']] = array('bom_id' => $bomId, 'version_id' => $versionId);
            out('BOM approved ' . $bom['bom_code']);
        } catch (Throwable $e) {
            $manifest['errors'][] = array('bom' => $bom['bom_code'], 'error' => $e->getMessage());
            out('BOM ERR ' . $bom['bom_code'] . ': ' . $e->getMessage());
        }
    }
}

// ---------------------------------------------------------------------------
// Opening stock
// ---------------------------------------------------------------------------
if (!$SKIP_STOCK) {
    out('Posting opening stock...');
    $allStockRows = array_merge(
        $pkg['packaging_boxes'],
        $pkg['pl_with_fabric'],
        $pkg['pl_without_fabric'],
        $pkg['packaging_raw_materials'],
        $iot['finished'],
        $iot['assemblies'],
        $iot['components'],
        $iot['consumables']
    );
    $posted = 0;
    foreach ($allStockRows as $row) {
        $code = $row['item_code'];
        $itemId = $manifest['ids']['items'][$code] ?? 0;
        $qty = (float) ($row['opening_qty'] ?? 0);
        if ($itemId <= 0 || $qty <= 0) {
            continue;
        }
        // skip if balance already exists
        $chk = $db->query("SELECT COALESCE(SUM(quantity_on_hand),0) q FROM inventory_stock_balances WHERE brand_id={$BRAND_ID} AND item_id={$itemId}");
        if ((float) $chk->fetch_assoc()['q'] > 0) {
            continue;
        }
        try {
            // For serialized FG: post qty without per-serial via opening, then create serial masters as available inventory records
            $res = $masters->saveOpeningStock($ctx, array(
                'warehouse_id' => $WAREHOUSE_ID,
                'location_id' => $LOCATION_ID,
                'item_id' => $itemId,
                'quantity' => $qty,
                'unit_cost' => (float) ($row['standard_cost'] ?? 0),
                'opening_date' => '2026-07-01',
                'remarks' => 'Opening stock | ' . $RUN_ID,
            ));
            $manifest['ids']['opening_stock'][] = array('item_code' => $code, 'opening_id' => $res['id'] ?? null, 'voucher_id' => $res['voucher_id'] ?? null, 'qty' => $qty);
            $posted++;

            if (!empty($row['batch_tracking_enabled'])) {
                $batchNo = 'B' . date('ym') . substr(preg_replace('/[^A-Z0-9]/', '', $code), -8) . '01';
                try {
                    $b = $track->saveBatch($ctx, array(
                        'item_id' => $itemId,
                        'batch_no' => $batchNo,
                        'manufactured_date' => '2026-06-15',
                        'expiry_date' => !empty($row['expiry_tracking_enabled']) ? '2027-06-15' : null,
                        'status' => 'active',
                        'remarks' => 'Opening batch | ' . $RUN_ID,
                    ));
                    $manifest['ids']['batches'][] = array('item_code' => $code, 'batch_id' => $b['id'] ?? null, 'batch_no' => $batchNo);
                } catch (Throwable $be) {
                    // non-fatal
                }
            }

            if (!empty($row['serial_tracking_enabled']) && !empty($row['serial_prefix'])) {
                $serialQty = min(5, (int) $qty); // create a controlled set of permanent serials
                for ($i = 1; $i <= $serialQty; $i++) {
                    $sn = $row['serial_prefix'] . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
                    try {
                        $s = $track->saveSerial($ctx, array(
                            'item_id' => $itemId,
                            'serial_no' => $sn,
                            'warehouse_id' => $WAREHOUSE_ID,
                            'location_id' => $LOCATION_ID,
                            'status' => 'available',
                            'warranty_months' => 12,
                            'remarks' => 'Opening serial | ' . $RUN_ID,
                        ));
                        $manifest['ids']['serials'][] = array('item_code' => $code, 'serial_no' => $sn, 'serial_id' => $s['id'] ?? null);
                    } catch (Throwable $se) {
                        // non-fatal
                    }
                }
            }
            if ($posted % 100 === 0) {
                out("  opening posted {$posted}");
            }
        } catch (Throwable $e) {
            $manifest['errors'][] = array('opening' => $code, 'error' => $e->getMessage());
            out('OPEN ERR ' . $code . ': ' . $e->getMessage());
        }
    }
    $manifest['counts']['opening_stock_posts'] = $posted;
    out("Opening stock posts: {$posted}");
}

// Post counts
$post = array();
foreach (array('inventory_items','inventory_categories','inventory_item_templates','inventory_item_attributes','inventory_product_families','inventory_boms','inventory_bom_versions','inventory_stock_balances','inventory_stock_ledger','inventory_serial_numbers','inventory_batches','inventory_reorder_rules') as $t) {
    $r = $db->query("SELECT COUNT(*) c FROM `{$t}` WHERE brand_id={$BRAND_ID}");
    $post[$t] = (int) $r->fetch_assoc()['c'];
}
$on = $db->query("SELECT COALESCE(SUM(quantity_on_hand),0) o, COALESCE(SUM(reserved_quantity),0) r FROM inventory_stock_balances WHERE brand_id={$BRAND_ID}")->fetch_assoc();
$post['on_hand_qty'] = (float) $on['o'];
$post['reserved_qty'] = (float) $on['r'];
$manifest['counts']['post'] = $post;
$manifest['finished_at'] = date('c');
$manifest['error_count'] = count($manifest['errors']);
jwrite($EV . '/IMPORT_MANIFEST.json', $manifest);
jwrite($EV . '/POST_IMPORT_COUNTS.json', $post);
out('IMPORT COMPLETE errors=' . $manifest['error_count']);
out('Items=' . $post['inventory_items'] . ' BOMs=' . $post['inventory_boms'] . ' on_hand=' . $post['on_hand_qty']);
exit($manifest['error_count'] > 50 ? 1 : 0);
