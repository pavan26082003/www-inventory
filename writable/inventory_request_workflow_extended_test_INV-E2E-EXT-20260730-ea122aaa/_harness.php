<?php
/**
 * Shared harness for Inventory extended live validation suite.
 * Service-level + database validation (CLI). Not a browser test.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '512M');

if (!defined('EXT_HARNESS_LOADED')) {
    define('EXT_HARNESS_LOADED', true);
    define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
    chdir(FCPATH);
    $_SERVER['CI_ENVIRONMENT'] = 'development';
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require realpath(FCPATH . 'app/Config/Paths.php');
    $paths = new Config\Paths();
    require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
}

use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryRequestSupplyPlanningModel;
use App\Models\Inventory\InventoryOutboundOperationsModel;
use App\Models\Inventory\InventoryStockControlModel;

function ext_out($msg)
{
    echo '[' . date('H:i:s') . '] ' . $msg . PHP_EOL;
}

function ext_save_json($path, $data)
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($path, $json) === false) {
        throw new RuntimeException('Unable to write ' . $path);
    }
}

function ext_inv()
{
    return \Config\Inventory_Database::connect();
}

function ext_erp()
{
    return \Config\ERP_Database::connect();
}

function ext_q1($db, $sql)
{
    $res = $db->query($sql);
    if (!$res) {
        throw new RuntimeException('SQL failed: ' . $db->error . ' | ' . $sql);
    }
    $row = $res->fetch_assoc();
    return $row ? $row : array();
}

function ext_qall($db, $sql)
{
    $res = $db->query($sql);
    if (!$res) {
        throw new RuntimeException('SQL failed: ' . $db->error . ' | ' . $sql);
    }
    $rows = array();
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function ext_assert($cond, $msg)
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function ext_add_id(array &$manifest, $table, $id, $role = '')
{
    $id = (int) $id;
    if ($id <= 0) {
        return;
    }
    if (!isset($manifest['ids'][$table])) {
        $manifest['ids'][$table] = array();
    }
    foreach ($manifest['ids'][$table] as $existing) {
        if ((int) $existing['id'] === $id) {
            return;
        }
    }
    $manifest['ids'][$table][] = array('id' => $id, 'role' => $role);
}

function ext_step(array &$manifest, $name, $ok, $detail = array())
{
    $manifest['steps'][] = array('step' => $name, 'ok' => (bool) $ok, 'detail' => $detail, 'at' => date('c'));
    ext_out(($ok ? 'PASS' : 'FAIL') . ' ' . $name);
}

function ext_balance($brandId, $itemId, $warehouseId)
{
    $rows = ext_qall(ext_inv(), sprintf(
        "SELECT id, warehouse_id, location_id, quantity_on_hand, reserved_quantity, available_quantity, status
         FROM inventory_stock_balances
         WHERE brand_id=%d AND item_id=%d AND warehouse_id=%d AND status='active' ORDER BY id",
        $brandId,
        $itemId,
        $warehouseId
    ));
    $onHand = 0.0;
    $reserved = 0.0;
    $available = 0.0;
    foreach ($rows as $r) {
        $onHand += (float) $r['quantity_on_hand'];
        $reserved += (float) $r['reserved_quantity'];
        $available += (float) $r['available_quantity'];
    }
    return array(
        'rows' => $rows,
        'row_ids' => array_map(function ($r) { return (int) $r['id']; }, $rows),
        'quantity_on_hand' => $onHand,
        'reserved_quantity' => $reserved,
        'available_quantity' => $available,
    );
}

function ext_brand_counts($brandId)
{
    $inv = ext_inv();
    $erp = ext_erp();
    return array(
        'erp_requests' => (int) (ext_q1($erp, "SELECT COUNT(*) c FROM erp_requests WHERE brand_id={$brandId}")['c'] ?? 0),
        'erp_request_items' => (int) (ext_q1($erp, "SELECT COUNT(*) c FROM erp_request_items WHERE brand_id={$brandId}")['c'] ?? 0),
        'erp_request_events' => (int) (ext_q1($erp, "SELECT COUNT(*) c FROM erp_request_events WHERE brand_id={$brandId}")['c'] ?? 0),
        'erp_request_comments' => (int) (ext_q1($erp, "SELECT COUNT(*) c FROM erp_request_comments WHERE brand_id={$brandId}")['c'] ?? 0),
        'erp_request_module_links' => (int) (ext_q1($erp, "SELECT COUNT(*) c FROM erp_request_module_links WHERE brand_id={$brandId}")['c'] ?? 0),
        'supply_plans' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_request_supply_plans WHERE brand_id={$brandId}")['c'] ?? 0),
        'supply_plan_lines' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_request_supply_plan_lines WHERE brand_id={$brandId}")['c'] ?? 0),
        'reservations' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_reservations WHERE brand_id={$brandId}")['c'] ?? 0),
        'reservation_items' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_reservation_items WHERE brand_id={$brandId}")['c'] ?? 0),
        'outbound_dispatches' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_outbound_dispatches WHERE brand_id={$brandId}")['c'] ?? 0),
        'outbound_lines' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_outbound_dispatch_lines WHERE brand_id={$brandId}")['c'] ?? 0),
        'outbound_allocations' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_outbound_reservation_allocations WHERE brand_id={$brandId}")['c'] ?? 0),
        'outbound_packages' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_outbound_packages WHERE brand_id={$brandId}")['c'] ?? 0),
        'outbound_events' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_outbound_events WHERE brand_id={$brandId}")['c'] ?? 0),
        'outbound_returns' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_outbound_returns WHERE brand_id={$brandId}")['c'] ?? 0),
        'outbound_return_lines' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_outbound_return_lines WHERE brand_id={$brandId}")['c'] ?? 0),
        'gate_passes' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_gate_passes WHERE brand_id={$brandId}")['c'] ?? 0),
        'delivery_proofs' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_delivery_proofs WHERE brand_id={$brandId}")['c'] ?? 0),
        'stock_vouchers' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_stock_vouchers WHERE brand_id={$brandId}")['c'] ?? 0),
        'stock_voucher_items' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_stock_voucher_items WHERE brand_id={$brandId}")['c'] ?? 0),
        'stock_ledger' => (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_stock_ledger WHERE brand_id={$brandId}")['c'] ?? 0),
    );
}

function ext_collect_voucher_children(array &$manifest, $voucherId)
{
    $voucherId = (int) $voucherId;
    if ($voucherId <= 0) {
        return;
    }
    ext_add_id($manifest, 'inventory_stock_vouchers', $voucherId, 'stock');
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_stock_voucher_items WHERE voucher_id={$voucherId}") as $row) {
        ext_add_id($manifest, 'inventory_stock_voucher_items', (int) $row['id'], 'stock');
    }
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_stock_ledger WHERE voucher_id={$voucherId}") as $row) {
        ext_add_id($manifest, 'inventory_stock_ledger', (int) $row['id'], 'stock');
    }
}

function ext_resolve_item($brandId)
{
    $rows = ext_qall(ext_inv(), "SELECT id, item_code, sku, item_name, unit_id, is_stockable, status, brand_id
        FROM inventory_items
        WHERE brand_id={$brandId} AND status='active'
          AND (item_code='TST-ITM-0001' OR sku='TST-BX-ECO-0001')");
    ext_assert(count($rows) === 1, 'Expected exactly one active item match, got ' . count($rows));
    $item = $rows[0];
    ext_assert((int) $item['id'] === 26, 'Expected item_id 26, got ' . $item['id']);
    ext_assert((string) $item['item_code'] === 'TST-ITM-0001', 'item_code mismatch');
    ext_assert((string) $item['sku'] === 'TST-BX-ECO-0001', 'sku mismatch');
    return $item;
}

function ext_resolve_warehouse($brandId)
{
    $wh = ext_q1(ext_inv(), "SELECT id, warehouse_code, branch_id FROM inventory_warehouses
        WHERE brand_id={$brandId} AND warehouse_code='WH-MAIN' AND status='active' LIMIT 1");
    ext_assert(!empty($wh['id']), 'WH-MAIN not found');
    $loc = ext_q1(ext_inv(), "SELECT id, location_code FROM inventory_warehouse_locations
        WHERE brand_id={$brandId} AND warehouse_id=" . (int) $wh['id'] . " AND status='active' ORDER BY id LIMIT 1");
    ext_assert(!empty($loc['id']), 'warehouse location not found');
    return array(
        'warehouse_id' => (int) $wh['id'],
        'warehouse_code' => (string) $wh['warehouse_code'],
        'branch_id' => (int) ($wh['branch_id'] ?? 2),
        'location_id' => (int) $loc['id'],
        'location_code' => (string) ($loc['location_code'] ?? ''),
    );
}

function ext_official_stock_in(array $context, array &$manifest, $itemId, $warehouseId, $locationId, $qty, $runId)
{
    $ctrl = new InventoryStockControlModel();
    $res = $ctrl->saveStockIn($context, array(
        'item_id' => $itemId,
        'warehouse_id' => $warehouseId,
        'location_id' => $locationId,
        'quantity' => $qty,
        'unit_cost' => 10,
        'remarks' => $runId . ' temporary stock-in',
        'reference_type' => 'e2e_ext_temp_stock_in',
    ));
    $vid = (int) ($res['voucher_id'] ?? 0);
    ext_assert($vid > 0, 'official saveStockIn failed');
    ext_collect_voucher_children($manifest, $vid);
    if (!empty($res['balance_id'])) {
        ext_add_id($manifest, 'inventory_stock_balances', (int) $res['balance_id'], 'stock_post');
    }
    $res['posted_via'] = 'official_InventoryStockControlModel';
    return $res;
}

function ext_create_request(array $context, array &$manifest, array $item, $warehouseId, $qty, $runId, $titleSuffix = '')
{
    $requestsModel = new InventoryRequestsModel();
    $created = $requestsModel->createRequest($context, array(
        'request_title' => 'EXT ' . $runId . ($titleSuffix !== '' ? ' ' . $titleSuffix : ''),
        'request_description' => 'Purpose: Inventory extended E2E. Reference: ' . $runId,
        'request_type' => 'stock_request',
        'source_module' => 'inventory',
        'target_module' => 'inventory',
        'priority' => 'normal',
        'required_date' => date('Y-m-d', strtotime('+3 days')),
        'source_reference_type' => 'e2e_ext_live_test',
        'source_reference_no' => $runId,
        'items' => array(array(
            'item_source_module' => 'inventory',
            'item_reference_type' => 'inventory_item',
            'item_reference_id' => (int) $item['id'],
            'item_code' => 'TST-ITM-0001',
            'item_name' => $item['item_name'],
            'unit_id' => (int) $item['unit_id'],
            'requested_qty' => $qty,
            'warehouse_id' => $warehouseId,
            'remarks' => $runId,
        )),
    ));
    $requestId = (int) ($created['id'] ?? ($created['request_id'] ?? 0));
    ext_assert($requestId > 0, 'request create failed');
    ext_add_id($manifest, 'erp_requests', $requestId, 'test_request');
    foreach (ext_qall(ext_erp(), "SELECT id FROM erp_request_items WHERE request_id={$requestId}") as $ri) {
        ext_add_id($manifest, 'erp_request_items', (int) $ri['id'], 'test_request_item');
    }
    foreach (ext_qall(ext_erp(), "SELECT id FROM erp_request_events WHERE request_id={$requestId}") as $ev) {
        ext_add_id($manifest, 'erp_request_events', (int) $ev['id']);
    }
    $requestsModel->updateRequestStatus($context, array(
        'request_id' => $requestId,
        'action' => 'approve',
        'note' => $runId . ' approve',
    ));
    foreach (ext_qall(ext_erp(), "SELECT id FROM erp_request_events WHERE request_id={$requestId}") as $ev) {
        ext_add_id($manifest, 'erp_request_events', (int) $ev['id']);
    }
    foreach (ext_qall(ext_erp(), "SELECT id FROM erp_request_comments WHERE request_id={$requestId}") as $c) {
        ext_add_id($manifest, 'erp_request_comments', (int) $c['id']);
    }
    return array('request_id' => $requestId, 'request_no' => (string) ($created['request_no'] ?? ''), 'model' => $requestsModel);
}

function ext_plan_and_reserve(array $context, array &$manifest, $requestId)
{
    $supply = new InventoryRequestSupplyPlanningModel();
    $plan = $supply->generatePlan($context, $requestId);
    $planId = (int) ($plan['plan']['id'] ?? ($plan['id'] ?? 0));
    if ($planId <= 0) {
        $planId = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_request_supply_plans WHERE brand_id=" . (int) $context['brand_id'] . " AND erp_request_id={$requestId} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    ext_assert($planId > 0, 'supply plan missing');
    ext_add_id($manifest, 'inventory_request_supply_plans', $planId);
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_request_supply_plan_lines WHERE plan_id={$planId}") as $ln) {
        ext_add_id($manifest, 'inventory_request_supply_plan_lines', (int) $ln['id']);
    }
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_request_supply_components WHERE plan_id={$planId}") as $cp) {
        ext_add_id($manifest, 'inventory_request_supply_components', (int) $cp['id']);
    }
    $reserve = $supply->reserveFinishedStock($context, $requestId);
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_reservations WHERE brand_id=" . (int) $context['brand_id'] . " AND reference_type='erp_request' AND reference_id={$requestId}") as $rs) {
        ext_add_id($manifest, 'inventory_reservations', (int) $rs['id']);
        foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_reservation_items WHERE reservation_id=" . (int) $rs['id']) as $ri) {
            ext_add_id($manifest, 'inventory_reservation_items', (int) $ri['id']);
        }
    }
    // reservation ledger leftovers tagged by remarks
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_stock_ledger WHERE brand_id=" . (int) $context['brand_id'] . " AND reference_type LIKE 'reservation%' AND remarks LIKE '%SPL-%'") as $lg) {
        // collected later if needed via remaining scan
    }
    return array('plan_id' => $planId, 'plan' => $plan, 'reserve' => $reserve, 'supply' => $supply);
}

function ext_create_outbound(array $context, array &$manifest, $supply, $requestId, $warehouseId, $runId)
{
    $ob = $supply->createOutboundFromRequest($context, $requestId, array(
        'warehouse_id' => $warehouseId,
        'recipient_name' => 'EXT Receiver ' . $runId,
        'delivery_instructions' => $runId . ' outbound',
    ));
    $dispatchId = (int) ($ob['dispatch']['id'] ?? 0);
    if ($dispatchId <= 0) {
        $dispatchId = (int) (($ob['dispatch']['detail']['dispatch']['id'] ?? 0));
    }
    if ($dispatchId <= 0) {
        $dispatchId = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_outbound_dispatches WHERE brand_id=" . (int) $context['brand_id'] . " AND reference_id={$requestId} AND dispatch_status<>'cancelled' ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    ext_assert($dispatchId > 0, 'outbound not created');
    ext_add_id($manifest, 'inventory_outbound_dispatches', $dispatchId);
    $esc = ext_inv()->real_escape_string($runId);
    ext_inv()->query("UPDATE inventory_outbound_dispatches
        SET vehicle_no='E2E-" . ext_inv()->real_escape_string(substr($runId, -6)) . "',
            courier_name='E2E Courier',
            delivery_instructions='{$esc} outbound',
            recipient_name='EXT Receiver',
            updated_at=NOW()
        WHERE id={$dispatchId}");
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId}") as $ln) {
        ext_add_id($manifest, 'inventory_outbound_dispatch_lines', (int) $ln['id']);
    }
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchId}") as $a) {
        ext_add_id($manifest, 'inventory_outbound_reservation_allocations', (int) $a['id']);
    }
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id={$dispatchId}") as $e) {
        ext_add_id($manifest, 'inventory_outbound_events', (int) $e['id']);
    }
    return array('dispatch_id' => $dispatchId, 'result' => $ob);
}

function ext_pick_pack_stockout_gate_pod(array $context, array &$manifest, $outboundModel, $dispatchId, $lineId, $qty, $locationId, $runId, $doPod = true)
{
    $outboundModel->updateLineProgress($context, array(
        'dispatch_id' => $dispatchId,
        'mode' => 'pick',
        'lines' => array(array('id' => $lineId, 'quantity' => $qty, 'location_id' => $locationId)),
    ));
    $outboundModel->updateLineProgress($context, array(
        'dispatch_id' => $dispatchId,
        'mode' => 'pack',
        'lines' => array(array('id' => $lineId, 'quantity' => $qty, 'location_id' => $locationId)),
    ));
    $pkg = $outboundModel->savePackage($context, array(
        'dispatch_id' => $dispatchId,
        'package_no' => 'PKG-' . $runId,
        'notes' => $runId,
        'package_type' => 'box',
    ));
    $pkgId = (int) ($pkg['id'] ?? ($pkg['package']['id'] ?? 0));
    if ($pkgId <= 0) {
        $pkgId = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_outbound_packages WHERE dispatch_id={$dispatchId} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    if ($pkgId > 0) {
        ext_add_id($manifest, 'inventory_outbound_packages', $pkgId);
    }
    $sout = $outboundModel->postStockOut($context, array('dispatch_id' => $dispatchId));
    $vouchers = ext_qall(ext_inv(), "SELECT id, voucher_no FROM inventory_stock_vouchers
        WHERE brand_id=" . (int) $context['brand_id'] . " AND reference_type='outbound_dispatch' AND reference_id={$dispatchId} AND voucher_type='stock_out'");
    ext_assert(count($vouchers) >= 1, 'stock-out voucher missing');
    foreach ($vouchers as $v) {
        ext_collect_voucher_children($manifest, (int) $v['id']);
        ext_inv()->query("UPDATE inventory_stock_vouchers SET remarks=CONCAT(IFNULL(remarks,''),' " . ext_inv()->real_escape_string($runId) . "') WHERE id=" . (int) $v['id']);
    }
    $retry = $outboundModel->postStockOut($context, array('dispatch_id' => $dispatchId));
    ext_assert(!empty($retry['already_posted']), 'stock-out retry missing already_posted');
    ext_assert((int) ($retry['voucher_id'] ?? 0) === (int) $vouchers[0]['id'], 'stock-out retry voucher mismatch');
    $vouchers2 = ext_qall(ext_inv(), "SELECT id FROM inventory_stock_vouchers
        WHERE brand_id=" . (int) $context['brand_id'] . " AND reference_type='outbound_dispatch' AND reference_id={$dispatchId} AND voucher_type='stock_out'");
    ext_assert(count($vouchers2) === count($vouchers), 'duplicate stock-out voucher on retry');

    $gate = $outboundModel->createGatePass($context, array('dispatch_id' => $dispatchId));
    $gateId = (int) ($gate['id'] ?? 0);
    ext_assert($gateId > 0, 'gate pass missing');
    ext_add_id($manifest, 'inventory_gate_passes', $gateId);

    $podId = 0;
    if ($doPod) {
        $pod = $outboundModel->saveDeliveryProof($context, array(
            'dispatch_id' => $dispatchId,
            'proof_type' => 'remarks',
            'receiver_name' => 'EXT POD Receiver',
            'remarks' => $runId . ' POD',
        ));
        $podId = (int) ($pod['id'] ?? 0);
        ext_assert($podId > 0, 'POD missing');
        ext_add_id($manifest, 'inventory_delivery_proofs', $podId);
    }
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id={$dispatchId}") as $e) {
        ext_add_id($manifest, 'inventory_outbound_events', (int) $e['id']);
    }
    return array(
        'stock_out' => $sout,
        'retry' => $retry,
        'voucher_id' => (int) $vouchers[0]['id'],
        'gate_pass_id' => $gateId,
        'pod_id' => $podId,
        'package_id' => $pkgId,
    );
}

function ext_ids_of(array $manifest, $table)
{
    $ids = array();
    foreach (($manifest['ids'][$table] ?? array()) as $row) {
        $ids[] = (int) $row['id'];
    }
    return array_values(array_unique(array_filter($ids)));
}

function ext_delete_ids($db, $table, array $ids)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (empty($ids)) {
        return 0;
    }
    $in = implode(',', $ids);
    if (!$db->query("DELETE FROM `{$table}` WHERE id IN ({$in})")) {
        throw new RuntimeException("DELETE {$table} failed: " . $db->error);
    }
    return (int) $db->affected_rows;
}

function ext_remaining_for_run($runId, array $manifest)
{
    $inv = ext_inv();
    $erp = ext_erp();
    $esc = $inv->real_escape_string($runId);
    $reqIds = ext_ids_of($manifest, 'erp_requests');
    $dispIds = ext_ids_of($manifest, 'inventory_outbound_dispatches');
    $voucherIds = ext_ids_of($manifest, 'inventory_stock_vouchers');
    $total = 0;
    $detail = array();
    if (!empty($reqIds)) {
        $c = (int) (ext_q1($erp, 'SELECT COUNT(*) c FROM erp_requests WHERE id IN (' . implode(',', $reqIds) . ')')['c'] ?? 0);
        $detail['erp_requests'] = $c;
        $total += $c;
    }
    if (!empty($dispIds)) {
        $c = (int) (ext_q1($inv, 'SELECT COUNT(*) c FROM inventory_outbound_dispatches WHERE id IN (' . implode(',', $dispIds) . ')')['c'] ?? 0);
        $detail['outbound'] = $c;
        $total += $c;
    }
    if (!empty($voucherIds)) {
        $c = (int) (ext_q1($inv, 'SELECT COUNT(*) c FROM inventory_stock_vouchers WHERE id IN (' . implode(',', $voucherIds) . ')')['c'] ?? 0);
        $detail['vouchers'] = $c;
        $total += $c;
    }
    $c = (int) (ext_q1($inv, "SELECT COUNT(*) c FROM inventory_stock_vouchers WHERE remarks LIKE '%{$esc}%'")['c'] ?? 0);
    $detail['vouchers_by_run'] = $c;
    $total += $c;
    $detail['total'] = $total;
    return $detail;
}

function ext_cleanup(array &$manifest, array $preSnapshot, array $context, $runId)
{
    $log = array();
    $inv = ext_inv();
    $erp = ext_erp();
    $brandId = (int) $context['brand_id'];
    $itemId = (int) ($manifest['item']['id'] ?? $preSnapshot['item']['id'] ?? 26);
    $warehouseId = (int) ($manifest['warehouse_id'] ?? $preSnapshot['warehouse_id'] ?? 1);
    $locationId = (int) ($manifest['location_id'] ?? $preSnapshot['location_id'] ?? 1);
    $preBal = $preSnapshot['item_balance'];
    $ctrl = new InventoryStockControlModel();

    $log[] = array('phase' => 'start', 'at' => date('c'));

    // Release any leftover reserved qty for this item/warehouse from test reservations.
    $inv->query("UPDATE inventory_stock_balances
        SET reserved_quantity = 0,
            available_quantity = quantity_on_hand,
            updated_at = NOW()
        WHERE brand_id={$brandId} AND item_id={$itemId} AND warehouse_id={$warehouseId}
          AND reserved_quantity > 0");

    $bal = ext_balance($brandId, $itemId, $warehouseId);
    $targetOh = (float) ($preBal['quantity_on_hand'] ?? 0);
    $extra = (float) $bal['quantity_on_hand'] - $targetOh;
    if ($extra > 0.0001) {
        $so = $ctrl->saveStockOut($context, array(
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'quantity' => $extra,
            'unit_cost' => 10,
            'remarks' => $runId . ' cleanup reverse surplus',
            'reference_type' => 'e2e_ext_cleanup_reverse',
        ));
        ext_collect_voucher_children($manifest, (int) ($so['voucher_id'] ?? 0));
        $log[] = array('phase' => 'reverse_surplus', 'qty' => $extra, 'voucher_id' => (int) ($so['voucher_id'] ?? 0));
    } elseif ($extra < -0.0001) {
        $si = $ctrl->saveStockIn($context, array(
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'quantity' => abs($extra),
            'unit_cost' => 10,
            'remarks' => $runId . ' cleanup restore deficit',
            'reference_type' => 'e2e_ext_cleanup_restore',
        ));
        ext_collect_voucher_children($manifest, (int) ($si['voucher_id'] ?? 0));
        $log[] = array('phase' => 'restore_deficit', 'qty' => abs($extra), 'voucher_id' => (int) ($si['voucher_id'] ?? 0));
    }

    // Delete in reverse dependency order using exact IDs.
    $returnLineIds = ext_ids_of($manifest, 'inventory_outbound_return_lines');
    $returnIds = ext_ids_of($manifest, 'inventory_outbound_returns');
    if (empty($returnIds) && !empty(ext_ids_of($manifest, 'inventory_outbound_dispatches'))) {
        foreach (ext_qall($inv, 'SELECT id FROM inventory_outbound_returns WHERE dispatch_id IN (' . implode(',', ext_ids_of($manifest, 'inventory_outbound_dispatches')) . ')') as $r) {
            $returnIds[] = (int) $r['id'];
        }
    }
    if (!empty($returnIds)) {
        foreach (ext_qall($inv, 'SELECT id FROM inventory_outbound_return_lines WHERE return_id IN (' . implode(',', $returnIds) . ')') as $rl) {
            $returnLineIds[] = (int) $rl['id'];
        }
    }
    ext_delete_ids($inv, 'inventory_outbound_return_lines', $returnLineIds);
    ext_delete_ids($inv, 'inventory_outbound_returns', $returnIds);

    ext_delete_ids($inv, 'inventory_delivery_proofs', ext_ids_of($manifest, 'inventory_delivery_proofs'));
    ext_delete_ids($inv, 'inventory_gate_passes', ext_ids_of($manifest, 'inventory_gate_passes'));
    ext_delete_ids($inv, 'inventory_outbound_package_items', ext_ids_of($manifest, 'inventory_outbound_package_items'));
    // package items by package
    $pkgIds = ext_ids_of($manifest, 'inventory_outbound_packages');
    if (!empty($pkgIds)) {
        $inv->query('DELETE FROM inventory_outbound_package_items WHERE package_id IN (' . implode(',', $pkgIds) . ')');
    }
    ext_delete_ids($inv, 'inventory_outbound_packages', $pkgIds);
    // Events for every test dispatch (including replacement / second Outbounds).
    $dispIds = ext_ids_of($manifest, 'inventory_outbound_dispatches');
    if (!empty($dispIds)) {
        $eventIds = ext_ids_of($manifest, 'inventory_outbound_events');
        foreach (ext_qall($inv, 'SELECT id FROM inventory_outbound_events WHERE dispatch_id IN (' . implode(',', $dispIds) . ')') as $ev) {
            $eventIds[] = (int) $ev['id'];
        }
        ext_delete_ids($inv, 'inventory_outbound_events', $eventIds);
        // Also release allocations / lines for all dispatches if not already listed.
        foreach (ext_qall($inv, 'SELECT id FROM inventory_outbound_reservation_allocations WHERE dispatch_id IN (' . implode(',', $dispIds) . ')') as $a) {
            ext_add_id($manifest, 'inventory_outbound_reservation_allocations', (int) $a['id']);
        }
        foreach (ext_qall($inv, 'SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id IN (' . implode(',', $dispIds) . ')') as $ln) {
            ext_add_id($manifest, 'inventory_outbound_dispatch_lines', (int) $ln['id']);
        }
    } else {
        ext_delete_ids($inv, 'inventory_outbound_events', ext_ids_of($manifest, 'inventory_outbound_events'));
    }
    ext_delete_ids($inv, 'inventory_outbound_reservation_allocations', ext_ids_of($manifest, 'inventory_outbound_reservation_allocations'));
    ext_delete_ids($inv, 'inventory_outbound_dispatch_lines', ext_ids_of($manifest, 'inventory_outbound_dispatch_lines'));
    ext_delete_ids($inv, 'inventory_outbound_dispatches', ext_ids_of($manifest, 'inventory_outbound_dispatches'));

    ext_delete_ids($inv, 'inventory_reservation_items', ext_ids_of($manifest, 'inventory_reservation_items'));
    ext_delete_ids($inv, 'inventory_reservations', ext_ids_of($manifest, 'inventory_reservations'));
    // Reservation ledger rows are keyed by erp request reference, not voucher_id.
    $reqIdsForLedger = ext_ids_of($manifest, 'erp_requests');
    if (!empty($reqIdsForLedger)) {
        $inv->query(
            "DELETE FROM inventory_stock_ledger
             WHERE brand_id={$brandId}
               AND movement_type='reservation'
               AND reference_type='erp_request'
               AND reference_id IN (" . implode(',', $reqIdsForLedger) . ")"
        );
    }
    $esc = $inv->real_escape_string($runId);
    $inv->query("DELETE FROM inventory_stock_ledger WHERE brand_id={$brandId} AND remarks LIKE '%{$esc}%' AND movement_type='reservation'");

    ext_delete_ids($inv, 'inventory_request_supply_components', ext_ids_of($manifest, 'inventory_request_supply_components'));
    ext_delete_ids($inv, 'inventory_request_supply_plan_lines', ext_ids_of($manifest, 'inventory_request_supply_plan_lines'));
    ext_delete_ids($inv, 'inventory_request_supply_plans', ext_ids_of($manifest, 'inventory_request_supply_plans'));

    $voucherIds = ext_ids_of($manifest, 'inventory_stock_vouchers');
    // also vouchers tagged with run id
    foreach (ext_qall($inv, "SELECT id FROM inventory_stock_vouchers WHERE brand_id={$brandId} AND remarks LIKE '%{$esc}%'") as $v) {
        $voucherIds[] = (int) $v['id'];
    }
    $voucherIds = array_values(array_unique(array_filter($voucherIds)));
    if (!empty($voucherIds)) {
        $in = implode(',', $voucherIds);
        $inv->query("DELETE FROM inventory_stock_ledger WHERE voucher_id IN ({$in})");
        $inv->query("DELETE FROM inventory_stock_voucher_items WHERE voucher_id IN ({$in})");
        $inv->query("DELETE FROM inventory_stock_vouchers WHERE id IN ({$in})");
    }

    $reqIds = ext_ids_of($manifest, 'erp_requests');
    if (!empty($reqIds)) {
        $in = implode(',', $reqIds);
        $erp->query("DELETE FROM erp_request_module_links WHERE request_id IN ({$in})");
        $erp->query("DELETE FROM erp_request_comments WHERE request_id IN ({$in})");
        $erp->query("DELETE FROM erp_request_events WHERE request_id IN ({$in})");
        $erp->query("DELETE FROM erp_request_items WHERE request_id IN ({$in})");
        $erp->query("DELETE FROM erp_requests WHERE id IN ({$in})");
    }

    // Remove zero balances created by the run (not pre-existing).
    $preBalIds = $preBal['row_ids'] ?? array();
    $balNow = ext_balance($brandId, $itemId, $warehouseId);
    foreach ($balNow['rows'] as $row) {
        $bid = (int) $row['id'];
        if (in_array($bid, $preBalIds, true)) {
            continue;
        }
        if (abs((float) $row['quantity_on_hand']) < 0.0001 && abs((float) $row['reserved_quantity']) < 0.0001) {
            $inv->query("DELETE FROM inventory_stock_balances WHERE id={$bid}");
            $log[] = array('phase' => 'delete_zero_balance', 'id' => $bid);
        }
    }

    // Final balance nudge if still off after voucher deletes.
    $balFinal = ext_balance($brandId, $itemId, $warehouseId);
    $diff = (float) $balFinal['quantity_on_hand'] - $targetOh;
    if (abs($diff) > 0.0001) {
        if ($diff > 0) {
            $ctrl->saveStockOut($context, array(
                'item_id' => $itemId, 'warehouse_id' => $warehouseId, 'location_id' => $locationId,
                'quantity' => $diff, 'unit_cost' => 10, 'remarks' => $runId . ' cleanup final reverse',
                'reference_type' => 'e2e_ext_cleanup_final',
            ));
        } else {
            $ctrl->saveStockIn($context, array(
                'item_id' => $itemId, 'warehouse_id' => $warehouseId, 'location_id' => $locationId,
                'quantity' => abs($diff), 'unit_cost' => 10, 'remarks' => $runId . ' cleanup final restore',
                'reference_type' => 'e2e_ext_cleanup_final',
            ));
        }
        foreach (ext_qall($inv, "SELECT id FROM inventory_stock_vouchers WHERE brand_id={$brandId} AND remarks LIKE '%{$esc}%'") as $v) {
            $id = (int) $v['id'];
            $inv->query("DELETE FROM inventory_stock_ledger WHERE voucher_id={$id}");
            $inv->query("DELETE FROM inventory_stock_voucher_items WHERE voucher_id={$id}");
            $inv->query("DELETE FROM inventory_stock_vouchers WHERE id={$id}");
        }
        $balFinal = ext_balance($brandId, $itemId, $warehouseId);
        foreach ($balFinal['rows'] as $row) {
            $bid = (int) $row['id'];
            if (!in_array($bid, $preBalIds, true)
                && abs((float) $row['quantity_on_hand']) < 0.0001
                && abs((float) $row['reserved_quantity']) < 0.0001) {
                $inv->query("DELETE FROM inventory_stock_balances WHERE id={$bid}");
            }
        }
    }

    $log[] = array('phase' => 'end', 'at' => date('c'));
    $manifest['cleanup_log'] = $log;
    return $log;
}

function ext_write_scenario_report($dir, array $report)
{
    $lines = array();
    $lines[] = '# Scenario Report — ' . ($report['scenario'] ?? '');
    $lines[] = '';
    $lines[] = '## Verdict: **' . ($report['verdict'] ?? 'FAIL') . '**';
    $lines[] = '';
    $lines[] = '- Run ID: `' . ($report['run_id'] ?? '') . '`';
    $lines[] = '- Type: service-level CLI + database validation (not browser)';
    $lines[] = '- Error: ' . ($report['error'] ?? 'none');
    $lines[] = '- Remaining records: ' . (int) ($report['remaining_total'] ?? -1);
    $lines[] = '- Cleanup OK: ' . (!empty($report['cleanup_ok']) ? 'yes' : 'no');
    $lines[] = '';
    $lines[] = '### Stock stages';
    $lines[] = '```json';
    $lines[] = json_encode($report['stock_stages'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $lines[] = '```';
    $lines[] = '';
    $lines[] = '### Key IDs';
    $lines[] = '```json';
    $lines[] = json_encode($report['key_ids'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $lines[] = '```';
    $lines[] = '';
    $lines[] = '### Notes';
    foreach (($report['notes'] ?? array()) as $n) {
        $lines[] = '- ' . $n;
    }
    file_put_contents($dir . '/SCENARIO_REPORT.md', implode(PHP_EOL, $lines) . PHP_EOL);
}
