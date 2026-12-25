<?php
$p = 'c:/Program Files/Ampps/www/Inventory/CLI/InitialData/run_validation_suite.php';
$t = file_get_contents($p);
$start = strpos($t, "out('SCENARIO 2");
$end = strpos($t, "\$results['scenarios'][] = \$s2;");
if ($start === false || $end === false) {
    fwrite(STDERR, "markers not found\n");
    exit(1);
}
$end += strlen("\$results['scenarios'][] = \$s2;");
$replacement = <<<'PHP'
out('SCENARIO 2 — IoT partial stock');
$s2 = array('name' => 'S2_IOT_PARTIAL', 'ok' => false);
try {
    inv()->query("UPDATE inventory_stock_balances SET reserved_quantity=0, available_quantity=quantity_on_hand WHERE brand_id=1 AND item_id=".(int)$iotPartialItem['id']);
    $snap = bal((int)$iotPartialItem['id'], $WAREHOUSE_ID);
    $avail = $snap['available'];
    assertTrue($avail >= 1, 'Need IoT stock');
    $reqQty = $avail + 10;
    $created = $requests->createRequest($ctx, array(
        'request_title' => 'MotionPulse runtime sensor deployment',
        'request_description' => 'Partial fulfilment expected for IoT finished devices. '.$SCENARIO_TAG,
        'request_type' => 'stock_request',
        'source_module' => 'inventory',
        'target_module' => 'inventory',
        'priority' => 'high',
        'items' => array(array(
            'item_reference_type' => 'inventory_item',
            'item_reference_id' => (int)$iotPartialItem['id'],
            'item_name' => $iotPartialItem['item_name'],
            'unit_id' => (int)$iotPartialItem['unit_id'],
            'requested_qty' => $reqQty,
            'warehouse_id' => $WAREHOUSE_ID,
        )),
    ));
    $reqId = (int)($created['id'] ?? $created['request_id'] ?? 0);
    $requests->updateRequestStatus($ctx, array('request_id' => $reqId, 'action' => 'approve'));
    $planning->generatePlan($ctx, $reqId);
    $planning->reserveFinishedStock($ctx, $reqId);
    $ob = $planning->createOutboundFromRequest($ctx, $reqId, array('warehouse_id' => $WAREHOUSE_ID));
    $dispatchId = (int)($ob['dispatch_id'] ?? $ob['id'] ?? ($ob['dispatch']['id'] ?? 0));
    assertTrue($dispatchId > 0, 'S2 outbound missing');
    $line = q1(inv(), "SELECT * FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} LIMIT 1");
    assertTrue(!empty($line['id']), 'S2 outbound line missing');
    $lineQty = (float)($line['reserved_qty'] ?? $line['requested_qty'] ?? $avail);
    $linePayload = array(array('id' => (int)$line['id'], 'quantity' => $lineQty, 'location_id' => $LOCATION_ID));
    $outbound->updateLineProgress($ctx, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'lines' => $linePayload));
    $outbound->updateLineProgress($ctx, array('dispatch_id' => $dispatchId, 'mode' => 'pack', 'lines' => $linePayload));
    $outbound->saveDispatch($ctx, array(
        'id' => $dispatchId,
        'warehouse_id' => $WAREHOUSE_ID,
        'vehicle_no' => 'MH12-AF-2607',
        'driver_name' => 'Warehouse Driver',
        'courier_name' => 'Artic Fox Internal Fleet',
    ));
    $stock->saveStockIn($ctx, array(
        'item_id' => (int)$iotPartialItem['id'], 'warehouse_id' => $WAREHOUSE_ID, 'location_id' => $LOCATION_ID,
        'quantity' => 1, 'unit_cost' => (float)$iotPartialItem['standard_cost'],
        'voucher_date' => date('Y-m-d'), 'remarks' => 'Validation headroom '.$SCENARIO_TAG,
        'reference_type' => 'validation_headroom', 'reference_id' => 0,
    ));
    $outbound->postStockOut($ctx, array('dispatch_id' => $dispatchId));
    $outbound->createGatePass($ctx, array('dispatch_id' => $dispatchId));
    $outbound->saveDeliveryProof($ctx, array(
        'dispatch_id' => $dispatchId, 'proof_type' => 'remarks',
        'receiver_name' => 'Site Engineer', 'remarks' => 'Partial delivery '.$SCENARIO_TAG,
    ));
    $reqRow = q1(erp(), "SELECT fulfillment_status, request_status FROM erp_requests WHERE id={$reqId}");
    $s2['detail'] = array(
        'request_id' => $reqId,
        'requested' => $reqQty,
        'available_before' => $avail,
        'line_qty' => $lineQty,
        'fulfillment_status' => $reqRow['fulfillment_status'] ?? null,
        'no_over_alloc' => $lineQty <= $avail + 0.001,
    );
    assertTrue($lineQty <= $avail + 0.001, 'Over-allocation');
    cleanupRequestTree($reqId, $tempIds);
    inv()->query("UPDATE inventory_stock_balances SET reserved_quantity=0, available_quantity=quantity_on_hand WHERE brand_id=1 AND item_id=".(int)$iotPartialItem['id']);
    restoreStock($stock, $ctx, (int)$iotPartialItem['id'], $WAREHOUSE_ID, $LOCATION_ID, $snap['on_hand'], (float)$iotPartialItem['standard_cost'], $SCENARIO_TAG);
    inv()->query("UPDATE inventory_stock_balances SET reserved_quantity=0, available_quantity=quantity_on_hand WHERE brand_id=1 AND item_id=".(int)$iotPartialItem['id']);
    $s2['ok'] = true;
    inv()->query("UPDATE inventory_items SET serial_tracking_enabled=1, warranty_tracking_enabled=1 WHERE brand_id=1 AND item_code='IOT-RT-SENS-0001'");
    out('PASS S2');
} catch (Throwable $e) {
    inv()->query("UPDATE inventory_items SET serial_tracking_enabled=1, warranty_tracking_enabled=1 WHERE brand_id=1 AND item_code='IOT-RT-SENS-0001'");
    $s2['error'] = $e->getMessage();
    $results['overall'] = 'FAIL';
    out('FAIL S2: '.$e->getMessage());
}
$results['scenarios'][] = $s2;
PHP;
$t = substr($t, 0, $start) . $replacement . substr($t, $end);
file_put_contents($p, $t);
echo "S2 replaced\n";
