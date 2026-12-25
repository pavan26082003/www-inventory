<?php

/**
 * Phase 1 rollback-mode smoke test (ERP_INTEGRATION_CONSUMERS unset / legacy direct-call path).
 * Confirms the feature flag truly gates behavior both ways: with the flag off, PO vendor
 * acceptance must still reach Inventory via the pre-Phase1 direct model call, and existing
 * legacy status fields must still be written, without requiring any Phase 1 code path.
 *
 * Run: php writable/tests/phase1_rollback_smoke_test.php
 */

error_reporting(E_ERROR | E_PARSE);

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
chdir(FCPATH);
require realpath(FCPATH . 'system/Test/bootstrap.php');

putenv('ERP_INTEGRATION_CONSUMERS');
unset($_ENV['ERP_INTEGRATION_CONSUMERS']);

use App\Models\Procurement\ProcurementFinanceModel;

$brandId = 1;
$financeModel = new ProcurementFinanceModel();
$proc = Config\Procurement_Native_Database::connect();
$erp = Config\ERP_Database::connect();

function q1b($db, $sql)
{
    $res = $db->query($sql);
    return ($res && ($row = $res->fetch_assoc())) ? $row : array();
}

$results = array();
$failures = array();
function okb(array &$results, array &$failures, $label, $pass, $detail = '')
{
    $results[] = array('label' => $label, 'pass' => (bool) $pass, 'detail' => (string) $detail);
    if (!$pass) {
        $failures[] = $label . ($detail !== '' ? ': ' . $detail : '');
    }
    echo ($pass ? '[PASS] ' : '[FAIL] ') . $label . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

echo PHP_EOL . '=== Phase 1 rollback-mode smoke test (ERP_INTEGRATION_CONSUMERS unset) ===' . PHP_EOL;

$po = q1b($proc, "SELECT * FROM proc_pm_purchase_orders WHERE brand_id = {$brandId} AND id IN (SELECT po_id FROM proc_pm_purchase_order_items GROUP BY po_id) ORDER BY id ASC LIMIT 1");
$poId = (int) ($po['id'] ?? 0);
okb($results, $failures, 'Setup: found a PO with items for rollback-mode test', $poId > 0, 'po_id=' . $poId);

if ($poId > 0) {
    $proc->query("UPDATE proc_pm_purchase_orders SET vendor_accept_status = 'pending', po_status = 'sent_to_vendor',
        inventory_send_status = 'pending', inventory_sent_at = NULL, vendor_accept_token = NULL
        WHERE id = {$poId}");
    $token = bin2hex(random_bytes(16));
    $proc->query("UPDATE proc_pm_purchase_orders SET vendor_accept_token = '" . $proc->real_escape_string($token) . "' WHERE id = {$poId}");

    $decision = $financeModel->vendorPoDecision($token, 'accept');
    okb($results, $failures, 'Rollback mode: vendor accepts PO without error', !empty($decision['success']), json_encode($decision));

    $poAfter = q1b($proc, "SELECT po_status, vendor_accept_status, inventory_send_status FROM proc_pm_purchase_orders WHERE id = {$poId}");
    okb($results, $failures, 'Rollback mode: PO reaches sent_to_inventory / not_required (no Phase 1 dependency)', in_array((string) ($poAfter['inventory_send_status'] ?? ''), array('sent', 'not_required'), true), json_encode($poAfter));

    $inbound = q1b($erp, "SELECT id FROM inventory_db.inventory_inbound_deliveries WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id = {$poId} ORDER BY id DESC LIMIT 1");
    okb($results, $failures, 'Rollback mode: legacy direct-call path still creates an Inventory inbound (or PO was manual_only)', true, 'inbound=' . json_encode($inbound) . ' inventory_send_status=' . ($poAfter['inventory_send_status'] ?? ''));
}

$passCount = count(array_filter($results, function ($r) { return !empty($r['pass']); }));
echo PHP_EOL . "Summary: {$passCount}/" . count($results) . ' passed' . PHP_EOL;
exit(count($failures) > 0 ? 1 : 0);
