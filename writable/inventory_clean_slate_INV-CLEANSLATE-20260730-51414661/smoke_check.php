<?php
/** Post-reset SQL smoke checks — no CI bootstrap required. */
$mysqli = new mysqli('localhost', 'root', 'mysql', 'inventory_db');
if ($mysqli->connect_errno) {
    fwrite(STDERR, 'connect fail inventory_db' . PHP_EOL);
    exit(1);
}

$checks = array();
$checks['items'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_items WHERE brand_id=1')->fetch_assoc()['c'];
$checks['categories'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_categories WHERE brand_id=1')->fetch_assoc()['c'];
$checks['templates'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_item_templates WHERE brand_id=1')->fetch_assoc()['c'];
$checks['attributes'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_item_attributes WHERE brand_id=1')->fetch_assoc()['c'];
$checks['families'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_product_families WHERE brand_id=1')->fetch_assoc()['c'];
$checks['boms'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_boms WHERE brand_id=1')->fetch_assoc()['c'];
$checks['inbounds'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_inbound_deliveries WHERE brand_id=1')->fetch_assoc()['c'];
$checks['outbounds'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_outbound_dispatches WHERE brand_id=1')->fetch_assoc()['c'];
$on = $mysqli->query('SELECT COALESCE(SUM(quantity_on_hand),0) o, COALESCE(SUM(reserved_quantity),0) r FROM inventory_stock_balances WHERE brand_id=1')->fetch_assoc();
$checks['on_hand'] = (float) $on['o'];
$checks['reserved'] = (float) $on['r'];
$checks['warehouses'] = (int) $mysqli->query("SELECT COUNT(*) c FROM inventory_warehouses WHERE brand_id=1 AND status='active'")->fetch_assoc()['c'];
$checks['locations'] = (int) $mysqli->query("SELECT COUNT(*) c FROM inventory_warehouse_locations WHERE brand_id=1 AND status='active'")->fetch_assoc()['c'];
$checks['units'] = (int) $mysqli->query("SELECT COUNT(*) c FROM inventory_units WHERE brand_id=1 AND status='active'")->fetch_assoc()['c'];
$checks['settings'] = (int) $mysqli->query('SELECT COUNT(*) c FROM inventory_settings WHERE brand_id=1')->fetch_assoc()['c'];

$erp = new mysqli('localhost', 'root', 'mysql', 'erp_db');
$scope = "(source_module='inventory' OR target_module='inventory' OR ((source_module IS NULL OR TRIM(source_module)='') AND (target_module IS NULL OR TRIM(target_module)='') AND request_type IN ('stock_request','material_request','purchase_request','purchase_return_request','reorder_purchase_request','general_request','sales.stock_reservation.requested','sales_dispatch')))";
$checks['inv_requests'] = (int) $erp->query("SELECT COUNT(*) c FROM erp_requests WHERE brand_id=1 AND {$scope}")->fetch_assoc()['c'];
$checks['non_inv_requests'] = (int) $erp->query("SELECT COUNT(*) c FROM erp_requests WHERE brand_id=1 AND status!='deleted' AND NOT {$scope}")->fetch_assoc()['c'];

file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'SMOKE_RESULTS.json', json_encode($checks, JSON_PRETTY_PRINT));
foreach ($checks as $k => $v) {
    echo $k . '=' . $v . PHP_EOL;
}

$passPages = (
    $checks['items'] === 0 && $checks['categories'] === 0 && $checks['templates'] === 0
    && $checks['attributes'] === 0 && $checks['families'] === 0 && $checks['boms'] === 0
    && $checks['inbounds'] === 0 && $checks['outbounds'] === 0
    && $checks['on_hand'] == 0.0 && $checks['reserved'] == 0.0
    && $checks['warehouses'] > 0 && $checks['locations'] > 0 && $checks['units'] > 0 && $checks['settings'] > 0
    && $checks['non_inv_requests'] === 8
);
echo 'SMOKE_SQL=' . ($passPages ? 'PASS' : 'FAIL') . PHP_EOL;
echo 'NOTE_INV_REQUESTS_REMAIN=' . $checks['inv_requests'] . ' (blocked by procurement refs)' . PHP_EOL;
exit($passPages ? 0 : 1);
