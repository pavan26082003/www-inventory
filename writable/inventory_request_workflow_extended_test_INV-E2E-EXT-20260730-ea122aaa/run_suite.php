<?php
/**
 * Extended live validation suite runner.
 * Suite: INV-E2E-EXT-20260730-ea122aaa
 *
 * Scenarios: PARTIAL, SHORTPICK, CANCEL, RETURN, CONCURRENCY
 * Type: service-level CLI + DB validation (not browser).
 */
require __DIR__ . '/_harness.php';

use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryRequestSupplyPlanningModel;
use App\Models\Inventory\InventoryOutboundOperationsModel;
use App\Models\Inventory\InventoryStockControlModel;

$SUITE_ID = 'INV-E2E-EXT-20260730-ea122aaa';
$SUITE_DIR = __DIR__;
$BRAND_ID = 1;
$USER_ID = 177;

$suiteResults = array(
    'suite_id' => $SUITE_ID,
    'started_at' => date('c'),
    'scenarios' => array(),
    'foreign_scope' => null,
    'duplicate_stock_out' => null,
    'static_checks' => array(),
);

file_put_contents($SUITE_DIR . '/SUITE_ID.txt', $SUITE_ID . PHP_EOL);

function run_scenario_shell($name, $callable)
{
    global $SUITE_ID, $SUITE_DIR, $BRAND_ID, $USER_ID, $suiteResults;
    $runId = $SUITE_ID . '-' . $name;
    $dir = $SUITE_DIR . DIRECTORY_SEPARATOR . $runId;
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    ext_out('======== SCENARIO ' . $name . ' / ' . $runId . ' ========');

    $manifest = array(
        'suite_id' => $SUITE_ID,
        'run_id' => $runId,
        'scenario' => $name,
        'status' => 'started',
        'created_at' => date('c'),
        'ids' => array(),
        'steps' => array(),
        'errors' => array(),
    );
    $preSnapshot = null;
    $workflowPassed = false;
    $cleanupOk = false;
    $error = null;
    $stockStages = array();
    $keyIds = array();
    $notes = array();
    $reportExtra = array();

    try {
        $item = ext_resolve_item($BRAND_ID);
        $wh = ext_resolve_warehouse($BRAND_ID);
        $manifest['item'] = $item;
        $manifest['warehouse_id'] = $wh['warehouse_id'];
        $manifest['location_id'] = $wh['location_id'];
        $manifest['branch_id'] = $wh['branch_id'];
        $context = array(
            'brand_id' => $BRAND_ID,
            'branch_id' => $wh['branch_id'],
            'user_id' => $USER_ID,
            'is_production' => false,
        );
        $preBal = ext_balance($BRAND_ID, (int) $item['id'], $wh['warehouse_id']);
        $preCounts = ext_brand_counts($BRAND_ID);
        $preCounts['stock_balances_item'] = count($preBal['rows']);
        $preSnapshot = array(
            'run_id' => $runId,
            'captured_at' => date('c'),
            'item' => $item,
            'warehouse_id' => $wh['warehouse_id'],
            'location_id' => $wh['location_id'],
            'item_balance' => $preBal,
            'brand_counts' => $preCounts,
        );
        ext_save_json($dir . '/PRE_TEST_SNAPSHOT.json', $preSnapshot);
        ext_step($manifest, 'pre_test_snapshot', true, array('available' => $preBal['available_quantity']));

        $result = $callable($context, $manifest, $item, $wh, $runId, $dir, $stockStages, $keyIds, $notes, $reportExtra);
        $workflowPassed = !empty($result['ok']);
        if (!empty($result['notes'])) {
            $notes = array_merge($notes, $result['notes']);
        }
        if (!empty($result['stock_stages'])) {
            $stockStages = array_merge($stockStages, $result['stock_stages']);
        }
        if (!empty($result['key_ids'])) {
            $keyIds = array_merge($keyIds, $result['key_ids']);
        }
        if (!empty($result['report_extra'])) {
            $reportExtra = array_merge($reportExtra, $result['report_extra']);
        }
        $manifest['status'] = $workflowPassed ? 'workflow_passed' : 'workflow_failed';
        ext_save_json($dir . '/TEST_MANIFEST.json', $manifest);
        ext_out($workflowPassed ? 'WORKFLOW PASSED' : 'WORKFLOW FAILED');
    } catch (Throwable $e) {
        $error = $e->getMessage();
        $manifest['errors'][] = array('message' => $error, 'file' => $e->getFile(), 'line' => $e->getLine());
        $manifest['status'] = 'workflow_failed';
        ext_out('WORKFLOW FAILED: ' . $error);
        ext_save_json($dir . '/TEST_MANIFEST.json', $manifest);
    }

    try {
        if ($preSnapshot === null && is_file($dir . '/PRE_TEST_SNAPSHOT.json')) {
            $preSnapshot = json_decode(file_get_contents($dir . '/PRE_TEST_SNAPSHOT.json'), true);
        }
        if ($preSnapshot === null) {
            throw new RuntimeException('Missing pre snapshot for cleanup');
        }
        $context = array(
            'brand_id' => $BRAND_ID,
            'branch_id' => (int) ($manifest['branch_id'] ?? 2),
            'user_id' => $USER_ID,
            'is_production' => false,
        );
        $log = ext_cleanup($manifest, $preSnapshot, $context, $runId);
        ext_save_json($dir . '/CLEANUP_LOG.json', $log);
        $cleanupOk = true;
    } catch (Throwable $e) {
        $cleanupOk = false;
        $manifest['cleanup_error'] = $e->getMessage();
        ext_out('CLEANUP ERROR: ' . $e->getMessage());
        ext_save_json($dir . '/CLEANUP_LOG.json', array('error' => $e->getMessage()));
    }

    $itemId = (int) ($manifest['item']['id'] ?? 26);
    $warehouseId = (int) ($manifest['warehouse_id'] ?? 1);
    $postBal = ext_balance($BRAND_ID, $itemId, $warehouseId);
    $postCounts = ext_brand_counts($BRAND_ID);
    $postCounts['stock_balances_item'] = count($postBal['rows']);
    $remaining = ext_remaining_for_run($runId, $manifest);
    // Recompute remaining strictly from manifest IDs after cleanup
    $remainingStrict = 0;
    foreach (array('erp_requests','inventory_outbound_dispatches','inventory_reservations','inventory_request_supply_plans','inventory_stock_vouchers','inventory_outbound_returns','inventory_delivery_proofs','inventory_gate_passes') as $t) {
        $ids = ext_ids_of($manifest, $t);
        if (empty($ids)) {
            continue;
        }
        $db = (strpos($t, 'erp_') === 0) ? ext_erp() : ext_inv();
        $c = (int) (ext_q1($db, 'SELECT COUNT(*) c FROM `' . $t . '` WHERE id IN (' . implode(',', $ids) . ')')['c'] ?? 0);
        $remainingStrict += $c;
    }
    $balMatch = $preSnapshot
        && abs($postBal['quantity_on_hand'] - $preSnapshot['item_balance']['quantity_on_hand']) < 0.0001
        && abs($postBal['reserved_quantity'] - $preSnapshot['item_balance']['reserved_quantity']) < 0.0001
        && abs($postBal['available_quantity'] - $preSnapshot['item_balance']['available_quantity']) < 0.0001
        && count($postBal['rows']) === count($preSnapshot['item_balance']['rows']);
    $countsMatch = true;
    $countCompare = array();
    if ($preSnapshot) {
        foreach ($preSnapshot['brand_counts'] as $k => $pre) {
            $post = $postCounts[$k] ?? null;
            $diff = ($post === null) ? null : ((int) $post - (int) $pre);
            $countCompare[] = array('table' => $k, 'pre' => $pre, 'post' => $post, 'diff' => $diff);
            if ($diff !== null && (int) $diff !== 0 && $k !== 'stock_balances_item') {
                // stock_balances_item already checked via balMatch rows
                if ($k !== 'stock_balances_item') {
                    $countsMatch = $countsMatch && ((int) $diff === 0);
                }
            }
        }
    }

    $verdict = ($workflowPassed && $cleanupOk && $remainingStrict === 0 && $balMatch && $countsMatch) ? 'PASS' : 'FAIL';
    $manifest['status'] = $verdict;
    ext_save_json($dir . '/TEST_MANIFEST.json', $manifest);
    ext_save_json($dir . '/POST_CLEANUP_SNAPSHOT.json', array(
        'run_id' => $runId,
        'item_balance' => $postBal,
        'brand_counts' => $postCounts,
        'remaining_strict' => $remainingStrict,
        'remaining_scan' => $remaining,
        'count_compare' => $countCompare,
        'cleanup_ok' => $cleanupOk,
        'balance_match' => $balMatch,
        'counts_match' => $countsMatch,
    ));

    $scenarioReport = array(
        'scenario' => $name,
        'run_id' => $runId,
        'verdict' => $verdict,
        'error' => $error,
        'cleanup_ok' => $cleanupOk,
        'remaining_total' => $remainingStrict,
        'stock_stages' => $stockStages,
        'key_ids' => $keyIds,
        'notes' => $notes,
        'report_extra' => $reportExtra,
    );
    ext_write_scenario_report($dir, $scenarioReport);
    $suiteResults['scenarios'][$name] = $scenarioReport;
    ext_out('SCENARIO ' . $name . ' => ' . $verdict . ' (remaining=' . $remainingStrict . ')');
    return $verdict === 'PASS';
}

// ---------------------------------------------------------------------------
// SCENARIO 1 — PARTIAL
// ---------------------------------------------------------------------------
run_scenario_shell('PARTIAL', function ($context, &$manifest, $item, $wh, $runId, $dir, &$stockStages, &$keyIds, &$notes) {
    $itemId = (int) $item['id'];
    $warehouseId = $wh['warehouse_id'];
    $locationId = $wh['location_id'];

    $need = 60.0;
    $si = ext_official_stock_in($context, $manifest, $itemId, $warehouseId, $locationId, $need, $runId);
    $bal = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($bal['available_quantity'] - 60) < 0.0001, 'available not 60 after setup');
    $stockStages['after_stock_in'] = $bal;
    ext_step($manifest, 'stock_setup', true, array('voucher_id' => $si['voucher_id'], 'posted_via' => $si['posted_via']));

    $created = ext_create_request($context, $manifest, $item, $warehouseId, 100, $runId);
    $requestId = $created['request_id'];
    $keyIds['request_id'] = $requestId;
    ext_step($manifest, 'create_approve', true, array('request_id' => $requestId));

    $pr = ext_plan_and_reserve($context, $manifest, $requestId);
    $planLines = ext_qall(ext_inv(), 'SELECT * FROM inventory_request_supply_plan_lines WHERE plan_id=' . (int) $pr['plan_id']);
    $stockAlloc = 0.0;
    $shortage = 0.0;
    foreach ($planLines as $pl) {
        $stockAlloc += (float) ($pl['stock_allocation_qty'] ?? 0);
        $shortage += (float) ($pl['shortage_qty'] ?? 0);
    }
    ext_assert(abs($stockAlloc - 60) < 0.0001, 'stock allocation expected 60 got ' . $stockAlloc);
    ext_assert(abs($shortage - 40) < 0.0001, 'shortage expected 40 got ' . $shortage);
    $balR = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($balR['quantity_on_hand'] - 60) < 0.0001 && abs($balR['reserved_quantity'] - 60) < 0.0001 && abs($balR['available_quantity']) < 0.0001, 'reserve stock mismatch');
    $stockStages['after_reserve'] = $balR;
    $keyIds['plan_id'] = (int) $pr['plan_id'];
    $keyIds['reservation_id'] = (int) ($pr['reserve']['reservation_id'] ?? 0);
    ext_step($manifest, 'plan_reserve', true, array('stock_alloc' => $stockAlloc, 'shortage' => $shortage));

    $ob = ext_create_outbound($context, $manifest, $pr['supply'], $requestId, $warehouseId, $runId);
    $dispatchId = $ob['dispatch_id'];
    $lines = ext_qall(ext_inv(), "SELECT * FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} AND status='active'");
    $lineQty = 0.0;
    foreach ($lines as $ln) {
        $lineQty += (float) $ln['requested_qty'];
    }
    ext_assert(abs($lineQty - 60) < 0.0001, 'outbound qty must be 60, got ' . $lineQty);
    $keyIds['dispatch_id'] = $dispatchId;
    $lineId = (int) $lines[0]['id'];
    $keyIds['dispatch_line_id'] = $lineId;
    ext_step($manifest, 'create_outbound', true, array('dispatch_id' => $dispatchId, 'qty' => $lineQty));

    // No second outbound for remaining 40 without stock
    $threw = false;
    try {
        $pr['supply']->createOutboundFromRequest($context, $requestId, array('warehouse_id' => $warehouseId));
    } catch (Throwable $e) {
        $threw = true;
        $notes[] = 'Second outbound blocked as expected: ' . $e->getMessage();
    }
    if (!$threw) {
        // if already_exists for the 60 outbound, that is OK
        $ob2 = $pr['supply']->createOutboundFromRequest($context, $requestId, array('warehouse_id' => $warehouseId));
        ext_assert(!empty($ob2['already_exists']), 'unexpected second outbound created');
        $notes[] = 'Retry returned already_exists for fully linked 60';
    }

    $outbound = new InventoryOutboundOperationsModel();
    $flow = ext_pick_pack_stockout_gate_pod($context, $manifest, $outbound, $dispatchId, $lineId, 60, $locationId, $runId, true);
    $suiteGlobalDup = $flow['retry'];
    $GLOBALS['suite_duplicate_stock_out'] = $suiteGlobalDup;
    $balOut = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($balOut['quantity_on_hand']) < 0.0001 && abs($balOut['reserved_quantity']) < 0.0001, 'after stock-out expected 0/0/0');
    $stockStages['after_stock_out'] = $balOut;
    $req = ext_q1(ext_erp(), "SELECT request_status, fulfillment_status FROM erp_requests WHERE id={$requestId}");
    ext_assert(($req['request_status'] ?? '') !== 'completed', 'request must not complete on partial delivery');
    ext_assert(($req['fulfillment_status'] ?? '') === 'partially_delivered', 'expected partially_delivered got ' . ($req['fulfillment_status'] ?? ''));
    $lineDel = ext_q1(ext_inv(), "SELECT delivered_qty, returned_qty FROM inventory_outbound_dispatch_lines WHERE id={$lineId}");
    ext_assert(abs((float) $lineDel['delivered_qty'] - 60) < 0.0001, 'delivered != 60');
    $keyIds['stock_out_voucher_id'] = $flow['voucher_id'];
    $keyIds['gate_pass_id'] = $flow['gate_pass_id'];
    $keyIds['pod_id'] = $flow['pod_id'];
    ext_step($manifest, 'deliver_partial', true, array('request' => $req, 'line' => $lineDel));

    // Foreign scope once during suite (on PARTIAL)
    $foreign = ext_q1(ext_erp(), "SELECT id FROM erp_requests WHERE brand_id=1 AND NOT (
        LOWER(COALESCE(source_module,''))='inventory' OR LOWER(COALESCE(target_module,''))='inventory'
        OR ((source_module IS NULL OR source_module='') AND (target_module IS NULL OR target_module='') AND request_type IN ('stock_request','material_request','inventory_transfer','store_issue'))
    ) ORDER BY id DESC LIMIT 1");
    if (!empty($foreign['id'])) {
        $before = ext_q1(ext_erp(), 'SELECT * FROM erp_requests WHERE id=' . (int) $foreign['id']);
        $hash = md5(json_encode($before));
        $blocked = false;
        $msg = '';
        try {
            (new InventoryRequestsModel())->findInventoryScopedRequestOrFail($context, (int) $foreign['id']);
            $msg = 'accepted';
        } catch (Throwable $e) {
            $blocked = ($e->getMessage() === 'This request does not belong to Inventory.');
            $msg = $e->getMessage();
        }
        $after = ext_q1(ext_erp(), 'SELECT * FROM erp_requests WHERE id=' . (int) $foreign['id']);
        ext_assert($blocked && md5(json_encode($after)) === $hash, 'foreign scope failed');
        $GLOBALS['suite_foreign_scope'] = array('foreign_id' => (int) $foreign['id'], 'message' => $msg, 'blocked' => true);
        ext_step($manifest, 'foreign_scope', true, array('foreign_id' => (int) $foreign['id'], 'message' => $msg));
    }

    return array('ok' => true, 'notes' => $notes, 'stock_stages' => $stockStages, 'key_ids' => $keyIds);
});

// ---------------------------------------------------------------------------
// SCENARIO 2 — SHORTPICK
// ---------------------------------------------------------------------------
run_scenario_shell('SHORTPICK', function ($context, &$manifest, $item, $wh, $runId, $dir, &$stockStages, &$keyIds, &$notes) {
    $itemId = (int) $item['id'];
    $warehouseId = $wh['warehouse_id'];
    $locationId = $wh['location_id'];

    ext_official_stock_in($context, $manifest, $itemId, $warehouseId, $locationId, 60, $runId);
    $stockStages['after_stock_in'] = ext_balance($context['brand_id'], $itemId, $warehouseId);

    $created = ext_create_request($context, $manifest, $item, $warehouseId, 60, $runId);
    $requestId = $created['request_id'];
    $pr = ext_plan_and_reserve($context, $manifest, $requestId);
    $stockStages['after_reserve'] = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($stockStages['after_reserve']['reserved_quantity'] - 60) < 0.0001, 'reserved != 60');

    $ob = ext_create_outbound($context, $manifest, $pr['supply'], $requestId, $warehouseId, $runId);
    $dispatchId = $ob['dispatch_id'];
    $line = ext_q1(ext_inv(), "SELECT * FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} AND status='active' LIMIT 1");
    $lineId = (int) $line['id'];
    $outbound = new InventoryOutboundOperationsModel();

    $shortReason = 'Physical count shortage during controlled E2E test';
    $outbound->updateLineProgress($context, array(
        'dispatch_id' => $dispatchId,
        'mode' => 'pick',
        'lines' => array(array('id' => $lineId, 'quantity' => 55, 'location_id' => $locationId)),
    ));
    // Tag short-pick reason on package notes / event via package
    $outbound->updateLineProgress($context, array(
        'dispatch_id' => $dispatchId,
        'mode' => 'pack',
        'lines' => array(array('id' => $lineId, 'quantity' => 55, 'location_id' => $locationId)),
    ));
    // packing > 55 must fail
    $packOver = false;
    try {
        $outbound->updateLineProgress($context, array(
            'dispatch_id' => $dispatchId,
            'mode' => 'pack',
            'lines' => array(array('id' => $lineId, 'quantity' => 60, 'location_id' => $locationId)),
        ));
    } catch (Throwable $e) {
        $packOver = true;
        $notes[] = 'Pack>picked blocked: ' . $e->getMessage();
    }
    ext_assert($packOver, 'packing 60 after pick 55 must fail');

    $pkg = $outbound->savePackage($context, array(
        'dispatch_id' => $dispatchId,
        'package_no' => 'PKG-' . $runId,
        'notes' => $shortReason . ' | ' . $runId,
        'package_type' => 'box',
    ));
    $pkgId = (int) ($pkg['id'] ?? 0);
    if ($pkgId <= 0) {
        $pkgId = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_outbound_packages WHERE dispatch_id={$dispatchId} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    ext_add_id($manifest, 'inventory_outbound_packages', $pkgId);

    $sout = $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    $vouchers = ext_qall(ext_inv(), "SELECT id FROM inventory_stock_vouchers WHERE reference_type='outbound_dispatch' AND reference_id={$dispatchId} AND voucher_type='stock_out'");
    ext_assert(count($vouchers) === 1, 'expected 1 stock-out voucher');
    ext_collect_voucher_children($manifest, (int) $vouchers[0]['id']);
    $lineAfter = ext_q1(ext_inv(), "SELECT picked_qty, packed_qty, dispatched_qty, requested_qty, reserved_qty FROM inventory_outbound_dispatch_lines WHERE id={$lineId}");
    ext_assert(abs((float) $lineAfter['picked_qty'] - 55) < 0.0001, 'picked != 55');
    ext_assert(abs((float) $lineAfter['dispatched_qty'] - 55) < 0.0001, 'dispatched != 55');
    // must not silently issue 60
    ext_assert(abs((float) $lineAfter['dispatched_qty'] - 60) > 0.0001, 'silently issued 60');

    $balOut = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($balOut['quantity_on_hand'] - 5) < 0.0001, 'on_hand expected 5 after issuing 55 from 60, got ' . $balOut['quantity_on_hand']);
    $stockStages['after_stock_out'] = $balOut;

    // Short-pick policy: remaining reservation open vs released
    $resOpen = ext_q1(ext_inv(), "SELECT COALESCE(SUM(ri.reserved_qty-ri.released_qty-ri.consumed_qty),0) o,
        COALESCE(SUM(ri.consumed_qty),0) c, COALESCE(SUM(ri.released_qty),0) r
        FROM inventory_reservation_items ri
        INNER JOIN inventory_reservations r ON r.id=ri.reservation_id
        WHERE r.brand_id={$context['brand_id']} AND r.reference_type='erp_request' AND r.reference_id={$requestId}");
    $allocOpen = ext_q1(ext_inv(), "SELECT COALESCE(SUM(allocated_qty-consumed_qty-released_qty),0) o
        FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchId}");
    $policy = 'unknown';
    if ((float) $resOpen['o'] + 0.0001 >= 5 && (float) $allocOpen['o'] < 0.0001) {
        $policy = 'A_reservation_remains_open_outbound_link_released';
    } elseif ((float) $resOpen['r'] + 0.0001 >= 5) {
        $policy = 'B_reservation_released_to_open_demand';
    }
    ext_assert($policy !== 'unknown', 'remaining 5 lost; res=' . json_encode($resOpen) . ' allocOpen=' . $allocOpen['o']);
    $notes[] = 'Short-pick policy: ' . $policy;
    $notes[] = 'Short-pick reason recorded on package notes: ' . $shortReason;

    $gate = $outbound->createGatePass($context, array('dispatch_id' => $dispatchId));
    $gateId = (int) ($gate['id'] ?? 0);
    if ($gateId <= 0) {
        $gateId = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_gate_passes WHERE brand_id={$context['brand_id']} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    ext_add_id($manifest, 'inventory_gate_passes', $gateId);
    $pod = $outbound->saveDeliveryProof($context, array(
        'dispatch_id' => $dispatchId,
        'proof_type' => 'remarks',
        'receiver_name' => 'EXT Shortpick POD',
        'remarks' => $runId . ' POD 55',
    ));
    ext_add_id($manifest, 'inventory_delivery_proofs', (int) ($pod['id'] ?? 0));
    $req = ext_q1(ext_erp(), "SELECT request_status, fulfillment_status FROM erp_requests WHERE id={$requestId}");
    ext_assert(($req['request_status'] ?? '') !== 'completed', 'request must remain incomplete');
    ext_assert(($req['fulfillment_status'] ?? '') === 'partially_delivered', 'expected partially_delivered');

    // Prove remaining 5 can create later outbound if reservation still open / stock available
    if (strpos($policy, 'A_') === 0) {
        $ob2 = $pr['supply']->createOutboundFromRequest($context, $requestId, array('warehouse_id' => $warehouseId));
        $dispatch2 = (int) ($ob2['dispatch']['id'] ?? ($ob2['dispatch']['detail']['dispatch']['id'] ?? 0));
        if ($dispatch2 <= 0 && !empty($ob2['already_exists'])) {
            $notes[] = 'Remaining 5 not yet dispatchable via already_exists path; reservation open qty=' . $resOpen['o'];
        } else {
            ext_assert($dispatch2 > 0 && $dispatch2 !== $dispatchId, 'expected second outbound for remaining 5');
            ext_add_id($manifest, 'inventory_outbound_dispatches', $dispatch2);
            foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatch2}") as $ln) {
                ext_add_id($manifest, 'inventory_outbound_dispatch_lines', (int) $ln['id']);
            }
            foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatch2}") as $a) {
                ext_add_id($manifest, 'inventory_outbound_reservation_allocations', (int) $a['id']);
            }
            $q2 = (float) (ext_q1(ext_inv(), "SELECT COALESCE(SUM(requested_qty),0) q FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatch2} AND status='active'")['q'] ?? 0);
            ext_assert(abs($q2 - 5) < 0.0001, 'second outbound qty expected 5 got ' . $q2);
            $notes[] = 'Second outbound ' . $dispatch2 . ' created for remaining 5 (not fully executed)';
            $keyIds['second_dispatch_id'] = $dispatch2;
        }
    } else {
        $notes[] = 'Policy B: remaining 5 released to open demand; second outbound requires re-reserve (not executed)';
    }

    $keyIds['request_id'] = $requestId;
    $keyIds['dispatch_id'] = $dispatchId;
    $keyIds['stock_out_voucher_id'] = (int) $vouchers[0]['id'];
    $keyIds['short_pick_policy'] = $policy;
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id={$dispatchId}") as $e) {
        ext_add_id($manifest, 'inventory_outbound_events', (int) $e['id']);
    }
    return array('ok' => true, 'notes' => $notes, 'stock_stages' => $stockStages, 'key_ids' => $keyIds);
});

// ---------------------------------------------------------------------------
// SCENARIO 3 — CANCEL
// ---------------------------------------------------------------------------
run_scenario_shell('CANCEL', function ($context, &$manifest, $item, $wh, $runId, $dir, &$stockStages, &$keyIds, &$notes) {
    $itemId = (int) $item['id'];
    $warehouseId = $wh['warehouse_id'];
    $locationId = $wh['location_id'];

    ext_official_stock_in($context, $manifest, $itemId, $warehouseId, $locationId, 60, $runId);
    $stockStages['after_stock_in'] = ext_balance($context['brand_id'], $itemId, $warehouseId);
    $created = ext_create_request($context, $manifest, $item, $warehouseId, 60, $runId);
    $requestId = $created['request_id'];
    $pr = ext_plan_and_reserve($context, $manifest, $requestId);
    $stockStages['after_reserve'] = ext_balance($context['brand_id'], $itemId, $warehouseId);
    $ob = ext_create_outbound($context, $manifest, $pr['supply'], $requestId, $warehouseId, $runId);
    $dispatchId = $ob['dispatch_id'];
    $line = ext_q1(ext_inv(), "SELECT * FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} AND status='active' LIMIT 1");
    $lineId = (int) $line['id'];
    $outbound = new InventoryOutboundOperationsModel();
    $outbound->updateLineProgress($context, array(
        'dispatch_id' => $dispatchId,
        'mode' => 'pick',
        'lines' => array(array('id' => $lineId, 'quantity' => 60, 'location_id' => $locationId)),
    ));
    $outbound->updateLineProgress($context, array(
        'dispatch_id' => $dispatchId,
        'mode' => 'pack',
        'lines' => array(array('id' => $lineId, 'quantity' => 60, 'location_id' => $locationId)),
    ));

    $outbound->updateStatus($context, array('dispatch_id' => $dispatchId, 'workflow_stage' => 'cancelled'));
    $disp = ext_q1(ext_inv(), "SELECT workflow_stage, dispatch_status FROM inventory_outbound_dispatches WHERE id={$dispatchId}");
    ext_assert(($disp['workflow_stage'] ?? '') === 'cancelled', 'not cancelled');
    $vCount = (int) (ext_q1(ext_inv(), "SELECT COUNT(*) c FROM inventory_stock_vouchers WHERE reference_type='outbound_dispatch' AND reference_id={$dispatchId} AND voucher_type='stock_out'")['c'] ?? 0);
    ext_assert($vCount === 0, 'stock-out voucher exists after cancel');
    $bal = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($bal['quantity_on_hand'] - 60) < 0.0001, 'on_hand changed on cancel');
    ext_assert(abs($bal['reserved_quantity'] - 60) < 0.0001, 'reservation not retained on request after cancel');
    $stockStages['after_cancel'] = $bal;
    $alloc = ext_q1(ext_inv(), "SELECT COALESCE(SUM(allocated_qty-consumed_qty-released_qty),0) o,
        COALESCE(SUM(CASE WHEN allocation_status='released' THEN 1 ELSE 0 END),0) released_rows
        FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchId}");
    ext_assert((float) $alloc['o'] < 0.0001, 'allocation still open after cancel');

    $postBlocked = false;
    try {
        $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    } catch (Throwable $e) {
        $postBlocked = true;
        $notes[] = 'Cancelled outbound stock-out blocked: ' . $e->getMessage();
    }
    ext_assert($postBlocked, 'cancelled outbound was posted');

    $ob2 = $pr['supply']->createOutboundFromRequest($context, $requestId, array(
        'warehouse_id' => $warehouseId,
        'recipient_name' => 'EXT Reuse ' . $runId,
        'delivery_instructions' => $runId . ' replacement outbound',
    ));
    $dispatch2 = (int) ($ob2['dispatch']['id'] ?? ($ob2['dispatch']['detail']['dispatch']['id'] ?? 0));
    ext_assert($dispatch2 > 0 && $dispatch2 !== $dispatchId, 'replacement outbound not created');
    ext_add_id($manifest, 'inventory_outbound_dispatches', $dispatch2);
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatch2}") as $ln) {
        ext_add_id($manifest, 'inventory_outbound_dispatch_lines', (int) $ln['id']);
    }
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatch2}") as $a) {
        ext_add_id($manifest, 'inventory_outbound_reservation_allocations', (int) $a['id']);
    }
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id IN ({$dispatchId},{$dispatch2})") as $e) {
        ext_add_id($manifest, 'inventory_outbound_events', (int) $e['id']);
    }
    $alloc2 = ext_q1(ext_inv(), "SELECT COALESCE(SUM(allocated_qty),0) a, COALESCE(SUM(released_qty),0) r,
        COALESCE(SUM(allocated_qty-consumed_qty-released_qty),0) o
        FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatch2} AND allocation_status IN ('active','partially_consumed')");
    ext_assert(abs((float) $alloc2['o'] - 60) < 0.0001, 'replacement alloc open != 60');
    ext_assert(abs((float) $alloc2['a'] - 60) < 0.0001 && abs((float) $alloc2['r']) < 0.0001, 'allocation drift on reuse');
    $cancelledStill = ext_q1(ext_inv(), "SELECT workflow_stage FROM inventory_outbound_dispatches WHERE id={$dispatchId}");
    ext_assert(($cancelledStill['workflow_stage'] ?? '') === 'cancelled', 'cancelled outbound not preserved');
    $req = ext_q1(ext_erp(), "SELECT request_status FROM erp_requests WHERE id={$requestId}");
    ext_assert(($req['request_status'] ?? '') !== 'completed', 'request completed after cancel');

    $keyIds = array(
        'request_id' => $requestId,
        'cancelled_dispatch_id' => $dispatchId,
        'replacement_dispatch_id' => $dispatch2,
        'replacement_alloc_open' => (float) $alloc2['o'],
    );
    $notes[] = 'Stopped after proving reservation reuse on replacement Outbound (no stock-out on replacement).';
    return array('ok' => true, 'notes' => $notes, 'stock_stages' => $stockStages, 'key_ids' => $keyIds);
});

// ---------------------------------------------------------------------------
// SCENARIO 4 — RETURN
// ---------------------------------------------------------------------------
run_scenario_shell('RETURN', function ($context, &$manifest, $item, $wh, $runId, $dir, &$stockStages, &$keyIds, &$notes) {
    $itemId = (int) $item['id'];
    $warehouseId = $wh['warehouse_id'];
    $locationId = $wh['location_id'];

    ext_official_stock_in($context, $manifest, $itemId, $warehouseId, $locationId, 60, $runId);
    $stockStages['after_stock_in'] = ext_balance($context['brand_id'], $itemId, $warehouseId);
    $created = ext_create_request($context, $manifest, $item, $warehouseId, 60, $runId);
    $requestId = $created['request_id'];
    $pr = ext_plan_and_reserve($context, $manifest, $requestId);
    $ob = ext_create_outbound($context, $manifest, $pr['supply'], $requestId, $warehouseId, $runId);
    $dispatchId = $ob['dispatch_id'];
    $lineId = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} AND status='active' LIMIT 1")['id'] ?? 0);
    $outbound = new InventoryOutboundOperationsModel();
    $flow = ext_pick_pack_stockout_gate_pod($context, $manifest, $outbound, $dispatchId, $lineId, 60, $locationId, $runId, true);
    $req = ext_q1(ext_erp(), "SELECT request_status, fulfillment_status FROM erp_requests WHERE id={$requestId}");
    ext_assert(($req['request_status'] ?? '') === 'completed', 'not completed before return');
    ext_assert(($req['fulfillment_status'] ?? '') === 'fully_delivered', 'not fully_delivered');
    $line = ext_q1(ext_inv(), "SELECT delivered_qty, returned_qty FROM inventory_outbound_dispatch_lines WHERE id={$lineId}");
    ext_assert(abs((float) $line['delivered_qty'] - 60) < 0.0001 && abs((float) $line['returned_qty']) < 0.0001, 'pre-return line mismatch');
    $stockStages['after_full_delivery'] = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($stockStages['after_full_delivery']['quantity_on_hand']) < 0.0001, 'on_hand should be 0 after full delivery stock-out');

    $returnRemarks = $runId . ' delivery return 10';
    $ret = $outbound->createReturn($context, array(
        'dispatch_id' => $dispatchId,
        'warehouse_id' => $warehouseId,
        'return_reason' => 'delivery_return',
        'remarks' => $returnRemarks,
        'lines' => array(array(
            'dispatch_line_id' => $lineId,
            'return_qty' => 10,
            'accepted_qty' => 10,
            'damaged_qty' => 0,
            'location_id' => $locationId,
            'notes' => $runId,
        )),
    ));
    $returnId = (int) ($ret['return_id'] ?? 0);
    ext_assert($returnId > 0, 'return not created');
    ext_add_id($manifest, 'inventory_outbound_returns', $returnId);
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_return_lines WHERE return_id={$returnId}") as $rl) {
        ext_add_id($manifest, 'inventory_outbound_return_lines', (int) $rl['id']);
    }

    $recv = $outbound->receiveReturn($context, array('return_id' => $returnId));
    foreach (($recv['vouchers'] ?? array()) as $v) {
        ext_collect_voucher_children($manifest, (int) ($v['voucher_id'] ?? 0));
    }
    $balAfterReturn = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($balAfterReturn['quantity_on_hand'] - 10) < 0.0001, 'on_hand expected +10 after return, got ' . $balAfterReturn['quantity_on_hand']);
    $stockStages['after_return_receipt'] = $balAfterReturn;
    $line2 = ext_q1(ext_inv(), "SELECT delivered_qty, returned_qty FROM inventory_outbound_dispatch_lines WHERE id={$lineId}");
    ext_assert(abs((float) $line2['returned_qty'] - 10) < 0.0001, 'returned != 10');
    $net = (float) $line2['delivered_qty'] - (float) $line2['returned_qty'];
    ext_assert(abs($net - 50) < 0.0001, 'net delivered != 50');
    $req2 = ext_q1(ext_erp(), "SELECT request_status, fulfillment_status FROM erp_requests WHERE id={$requestId}");
    ext_assert(($req2['request_status'] ?? '') !== 'completed', 'request still completed after return');
    ext_assert(($req2['fulfillment_status'] ?? '') === 'partially_delivered', 'expected partially_delivered after return');
    $notes[] = 'Request reopened: ' . ($req2['request_status'] ?? '') . ' / ' . ($req2['fulfillment_status'] ?? '');

    // Retry same return (create) — idempotent by remarks
    $ret2 = $outbound->createReturn($context, array(
        'dispatch_id' => $dispatchId,
        'warehouse_id' => $warehouseId,
        'return_reason' => 'delivery_return',
        'remarks' => $returnRemarks,
        'lines' => array(array(
            'dispatch_line_id' => $lineId,
            'return_qty' => 10,
            'accepted_qty' => 10,
            'location_id' => $locationId,
        )),
    ));
    ext_assert(!empty($ret2['already_exists']) && (int) ($ret2['return_id'] ?? 0) === $returnId, 'return create retry not idempotent');
    $recv2 = $outbound->receiveReturn($context, array('return_id' => $returnId));
    $balRetry = ext_balance($context['brand_id'], $itemId, $warehouseId);
    ext_assert(abs($balRetry['quantity_on_hand'] - 10) < 0.0001, 'second stock increase on return retry');
    $line3 = ext_q1(ext_inv(), "SELECT returned_qty FROM inventory_outbound_dispatch_lines WHERE id={$lineId}");
    ext_assert(abs((float) $line3['returned_qty'] - 10) < 0.0001, 'duplicate returned qty');
    $retCount = (int) (ext_q1(ext_inv(), "SELECT COUNT(*) c FROM inventory_outbound_returns WHERE dispatch_id={$dispatchId}")['c'] ?? 0);
    ext_assert($retCount === 1, 'duplicate return receipt rows');

    // POD still historically present
    $podCount = (int) (ext_q1(ext_inv(), "SELECT COUNT(*) c FROM inventory_delivery_proofs WHERE dispatch_id={$dispatchId}")['c'] ?? 0);
    ext_assert($podCount >= 1, 'POD history missing');

    $keyIds = array(
        'request_id' => $requestId,
        'dispatch_id' => $dispatchId,
        'return_id' => $returnId,
        'stock_out_voucher_id' => $flow['voucher_id'],
        'return_vouchers' => array_map(function ($v) { return (int) ($v['voucher_id'] ?? 0); }, $recv['vouchers'] ?? array()),
    );
    foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id={$dispatchId}") as $e) {
        ext_add_id($manifest, 'inventory_outbound_events', (int) $e['id']);
    }
    return array('ok' => true, 'notes' => $notes, 'stock_stages' => $stockStages, 'key_ids' => $keyIds);
});

// ---------------------------------------------------------------------------
// SCENARIO 5 — CONCURRENCY
// ---------------------------------------------------------------------------
run_scenario_shell('CONCURRENCY', function ($context, &$manifest, $item, $wh, $runId, $dir, &$stockStages, &$keyIds, &$notes) {
    $itemId = (int) $item['id'];
    $warehouseId = $wh['warehouse_id'];
    $locationId = $wh['location_id'];
    $reps = array();

    for ($rep = 1; $rep <= 3; $rep++) {
        $repId = $runId . '-R' . $rep;
        ext_out('Concurrency repetition ' . $rep);

        // Reset item stock to exactly 100 available for this repetition.
        $bal = ext_balance($context['brand_id'], $itemId, $warehouseId);
        if ($bal['reserved_quantity'] > 0.0001) {
            ext_inv()->query("UPDATE inventory_stock_balances SET reserved_quantity=0, available_quantity=quantity_on_hand, updated_at=NOW()
                WHERE brand_id={$context['brand_id']} AND item_id={$itemId} AND warehouse_id={$warehouseId}");
            $bal = ext_balance($context['brand_id'], $itemId, $warehouseId);
        }
        $diff = 100.0 - (float) $bal['available_quantity'];
        if ($diff > 0.0001) {
            $si = ext_official_stock_in($context, $manifest, $itemId, $warehouseId, $locationId, $diff, $repId);
        } elseif ($diff < -0.0001) {
            $ctrl = new InventoryStockControlModel();
            $so = $ctrl->saveStockOut($context, array(
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId,
                'quantity' => abs($diff),
                'unit_cost' => 10,
                'remarks' => $repId . ' trim to 100',
                'reference_type' => 'e2e_ext_concurrency_trim',
            ));
            ext_collect_voucher_children($manifest, (int) ($so['voucher_id'] ?? 0));
        }
        $stockStages['rep' . $rep . '_before'] = ext_balance($context['brand_id'], $itemId, $warehouseId);
        ext_assert(abs($stockStages['rep' . $rep . '_before']['available_quantity'] - 100) < 0.0001, 'rep setup available != 100');

        $a = ext_create_request($context, $manifest, $item, $warehouseId, 70, $repId . '-A', 'A');
        $b = ext_create_request($context, $manifest, $item, $warehouseId, 70, $repId . '-B', 'B');
        $reqA = $a['request_id'];
        $reqB = $b['request_id'];

        // Generate plans sequentially (planning is read-mostly); reserve concurrently.
        $supply = new InventoryRequestSupplyPlanningModel();
        $planA = $supply->generatePlan($context, $reqA);
        $planB = $supply->generatePlan($context, $reqB);
        $planIdA = (int) ($planA['plan']['id'] ?? 0);
        $planIdB = (int) ($planB['plan']['id'] ?? 0);
        if ($planIdA <= 0) {
            $planIdA = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_request_supply_plans WHERE erp_request_id={$reqA} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
        }
        if ($planIdB <= 0) {
            $planIdB = (int) (ext_q1(ext_inv(), "SELECT id FROM inventory_request_supply_plans WHERE erp_request_id={$reqB} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
        }
        ext_add_id($manifest, 'inventory_request_supply_plans', $planIdA);
        ext_add_id($manifest, 'inventory_request_supply_plans', $planIdB);
        foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_request_supply_plan_lines WHERE plan_id IN ({$planIdA},{$planIdB})") as $ln) {
            ext_add_id($manifest, 'inventory_request_supply_plan_lines', (int) $ln['id']);
        }

        $worker = dirname($dir) . '/concurrency_worker.php';
        $barrier = $dir . '/barrier_r' . $rep . '.flag';
        @unlink($barrier);
        $outA = $dir . '/worker_a_r' . $rep . '.json';
        $outB = $dir . '/worker_b_r' . $rep . '.json';
        @unlink($outA);
        @unlink($outB);

        $php = PHP_BINARY ?: 'php';
        $cmdA = array($php, $worker, (string) $reqA, $barrier, $outA, (string) $context['branch_id']);
        $cmdB = array($php, $worker, (string) $reqB, $barrier, $outB, (string) $context['branch_id']);
        $desc = array(0 => array('pipe', 'r'), 1 => array('file', $dir . '/worker_a_r' . $rep . '.log', 'w'), 2 => array('file', $dir . '/worker_a_r' . $rep . '.err', 'w'));
        $descB = array(0 => array('pipe', 'r'), 1 => array('file', $dir . '/worker_b_r' . $rep . '.log', 'w'), 2 => array('file', $dir . '/worker_b_r' . $rep . '.err', 'w'));
        $procA = proc_open($cmdA, $desc, $pipesA, FCPATH);
        $procB = proc_open($cmdB, $descB, $pipesB, FCPATH);
        if (!is_resource($procA) || !is_resource($procB)) {
            throw new RuntimeException('Unable to start concurrency workers');
        }
        if (isset($pipesA[0])) {
            fclose($pipesA[0]);
        }
        if (isset($pipesB[0])) {
            fclose($pipesB[0]);
        }

        // Release barrier after both processes are alive.
        usleep(500000);
        file_put_contents($barrier, 'go');

        $deadline = time() + 90;
        while (time() < $deadline && (!is_file($outA) || !is_file($outB))) {
            usleep(200000);
        }
        // Reap processes
        if (is_resource($procA)) {
            proc_close($procA);
        }
        if (is_resource($procB)) {
            proc_close($procB);
        }
        ext_assert(is_file($outA) && is_file($outB), 'concurrency workers did not finish');
        $resA = json_decode(file_get_contents($outA), true);
        $resB = json_decode(file_get_contents($outB), true);
        ext_assert(is_array($resA) && is_array($resB), 'invalid worker output');

        foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_reservations WHERE reference_type='erp_request' AND reference_id IN ({$reqA},{$reqB})") as $rs) {
            ext_add_id($manifest, 'inventory_reservations', (int) $rs['id']);
            foreach (ext_qall(ext_inv(), 'SELECT id FROM inventory_reservation_items WHERE reservation_id=' . (int) $rs['id']) as $ri) {
                ext_add_id($manifest, 'inventory_reservation_items', (int) $ri['id']);
            }
        }

        $balAfter = ext_balance($context['brand_id'], $itemId, $warehouseId);
        $stockStages['rep' . $rep . '_after'] = $balAfter;
        $reservedTotal = (float) $balAfter['reserved_quantity'];
        $onHand = (float) $balAfter['quantity_on_hand'];
        $available = (float) $balAfter['available_quantity'];
        ext_assert($reservedTotal <= 100.0001, 'over-reservation: reserved=' . $reservedTotal);
        ext_assert($available + 0.0001 >= 0, 'negative available');
        ext_assert(abs($available - ($onHand - $reservedTotal)) < 0.0001, 'available math broken');
        ext_assert(abs($reservedTotal - 100) < 0.0001, 'expected combined reserve = 100 got ' . $reservedTotal);

        $openA = (float) (ext_q1(ext_inv(), "SELECT COALESCE(SUM(ri.reserved_qty-ri.released_qty-ri.consumed_qty),0) o
            FROM inventory_reservation_items ri INNER JOIN inventory_reservations r ON r.id=ri.reservation_id
            WHERE r.reference_type='erp_request' AND r.reference_id={$reqA}")['o'] ?? 0);
        $openB = (float) (ext_q1(ext_inv(), "SELECT COALESCE(SUM(ri.reserved_qty-ri.released_qty-ri.consumed_qty),0) o
            FROM inventory_reservation_items ri INNER JOIN inventory_reservations r ON r.id=ri.reservation_id
            WHERE r.reference_type='erp_request' AND r.reference_id={$reqB}")['o'] ?? 0);
        ext_assert(abs(($openA + $openB) - $reservedTotal) < 0.0001 || abs(($openA + $openB) - 100) < 0.0001, 'request reservation sum mismatch');
        ext_assert($openA <= 70.0001 && $openB <= 70.0001, 'single request reserved >70');
        ext_assert($openA + $openB <= 100.0001, 'combined request reservations >100');

        // No duplicate reservation headers per request
        $cA = (int) (ext_q1(ext_inv(), "SELECT COUNT(*) c FROM inventory_reservations WHERE reference_type='erp_request' AND reference_id={$reqA} AND reservation_status IN ('active','partially_consumed')")['c'] ?? 0);
        $cB = (int) (ext_q1(ext_inv(), "SELECT COUNT(*) c FROM inventory_reservations WHERE reference_type='erp_request' AND reference_id={$reqB} AND reservation_status IN ('active','partially_consumed')")['c'] ?? 0);
        ext_assert($cA <= 1 && $cB <= 1, 'duplicate reservation rows');

        $reps[] = array(
            'rep' => $rep,
            'request_a' => $reqA,
            'request_b' => $reqB,
            'reserved_a' => $openA,
            'reserved_b' => $openB,
            'balance_reserved' => $reservedTotal,
            'worker_a' => $resA,
            'worker_b' => $resB,
        );
        $notes[] = "Rep {$rep}: A={$openA}, B={$openB}, balance_reserved={$reservedTotal}";

        // Clear reservations between reps so next setup is clean (IDs stay in manifest for final cleanup).
        foreach (ext_qall(ext_inv(), "SELECT id FROM inventory_reservations WHERE reference_type='erp_request' AND reference_id IN ({$reqA},{$reqB})") as $rs) {
            $rid = (int) $rs['id'];
            ext_inv()->query("DELETE FROM inventory_reservation_items WHERE reservation_id={$rid}");
            ext_inv()->query("DELETE FROM inventory_reservations WHERE id={$rid}");
        }
        ext_inv()->query("UPDATE inventory_stock_balances SET reserved_quantity=0, available_quantity=quantity_on_hand, updated_at=NOW()
            WHERE brand_id={$context['brand_id']} AND item_id={$itemId} AND warehouse_id={$warehouseId}");
    }

    $keyIds['concurrency_reps'] = $reps;
    return array('ok' => true, 'notes' => $notes, 'stock_stages' => $stockStages, 'key_ids' => $keyIds, 'report_extra' => array('concurrency' => $reps));
});

// Static checks
$suiteResults['static_checks'] = array(
    'php_l_outbound' => 'see runner log',
    'sql_patch_permanent' => 'Inventory/DB/patches/2026_07_30_inventory_outbound_reservation_allocation_idempotency_v2.sql',
    'unique_index' => ext_q1(ext_inv(), "SELECT COUNT(*) c FROM information_schema.statistics
        WHERE table_schema='inventory_db' AND table_name='inventory_outbound_reservation_allocations'
          AND index_name='uq_outbound_reservation_item'")['c'] ?? 0,
);
$suiteResults['foreign_scope'] = $GLOBALS['suite_foreign_scope'] ?? null;
$suiteResults['duplicate_stock_out'] = $GLOBALS['suite_duplicate_stock_out'] ?? null;
$suiteResults['finished_at'] = date('c');

$allPass = true;
foreach ($suiteResults['scenarios'] as $s) {
    if (($s['verdict'] ?? '') !== 'PASS') {
        $allPass = false;
    }
}
$suiteResults['overall'] = $allPass ? 'PASS' : 'FAIL';
ext_save_json($SUITE_DIR . '/SUITE_RESULTS.json', $suiteResults);

ext_out('OVERALL ' . $suiteResults['overall']);
exit($allPass ? 0 : 1);
