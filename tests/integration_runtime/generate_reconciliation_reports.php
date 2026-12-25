<?php

/** Generate read-only Phase 1 contract and reconciliation CSV evidence. */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

$outputDir = isset($argv[1]) ? rtrim((string) $argv[1], '\\/ ') : '';
if ($outputDir === '') {
    throw new RuntimeException('Output directory argument is required.');
}
if (!is_dir($outputDir) && !mkdir($outputDir, 0775, true) && !is_dir($outputDir)) {
    throw new RuntimeException('Unable to create output directory: ' . $outputDir);
}

$erp = Config\ERP_Database::connect();
$proc = Config\Procurement_Native_Database::connect();
$inv = Config\Inventory_Database::connect();
$fin = Config\Finance_Database::connect();

$all = static function (mysqli $db, string $sql): array {
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException($db->error ?: 'Query failed.');
    }
    $rows = array();
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();
    return $rows;
};

$writeCsv = static function (string $name, array $headers, array $rows) use ($outputDir): void {
    $path = $outputDir . DIRECTORY_SEPARATOR . $name;
    $handle = fopen($path, 'wb');
    if (!$handle) {
        throw new RuntimeException('Unable to write ' . $path);
    }
    fputcsv($handle, $headers);
    foreach ($rows as $row) {
        $ordered = array();
        foreach ($headers as $header) {
            $ordered[] = isset($row[$header]) ? $row[$header] : '';
        }
        fputcsv($handle, $ordered);
    }
    fclose($handle);
};

$contractHeaders = array(
    'event_key', 'source_module', 'target_module', 'producer_file', 'producer_method',
    'consumer_file', 'consumer_method', 'schema_version', 'source_reference_type',
    'source_reference_id', 'idempotency_key', 'correlation_id', 'required_payload_fields',
    'producer_status', 'consumer_status', 'exact_contract_match', 'issue', 'recommended_action'
);
$contracts = array(
    array(
        'event_key' => 'inventory.purchase_request.procurement_requested', 'source_module' => 'inventory', 'target_module' => 'procurement',
        'producer_file' => 'app/Models/Inventory/InventoryPlanningModel.php', 'producer_method' => 'sendPurchaseSuggestionsToProcurement',
        'consumer_file' => 'app/Models/Procurement/ProcurementIncomingModel.php', 'consumer_method' => 'acceptIncoming',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'inventory_purchase_request', 'source_reference_id' => 'MIR.reference_id / payload request id',
        'idempotency_key' => 'not consistently populated historically', 'correlation_id' => 'not consistently populated historically',
        'required_payload_fields' => 'brand_id, request_no, items, source_module, target_module', 'producer_status' => 'active',
        'consumer_status' => 'manual controller/model intake; no registered per-message worker', 'exact_contract_match' => 'NO',
        'issue' => 'Six historical messages remain processing and the new runtime intentionally has no auto-intake consumer.',
        'recommended_action' => 'Reconcile each request and add an idempotent per-message adapter in Phase 2 before replay.'
    ),
    array(
        'event_key' => 'procurement.finance_approval.requested', 'source_module' => 'procurement', 'target_module' => 'finance',
        'producer_file' => 'app/Models/Procurement/ProcurementFinanceModel.php', 'producer_method' => 'createFinanceErpRequest',
        'consumer_file' => 'app/Services/Integration/Consumers/FinanceInboundMessageConsumer.php', 'consumer_method' => 'consume',
        'schema_version' => 'legacy/blank or 1.0', 'source_reference_type' => 'proc_pm_finance_handoff', 'source_reference_id' => 'handoff_id',
        'idempotency_key' => 'MIR id fallback when missing', 'correlation_id' => 'MIR id fallback when missing',
        'required_payload_fields' => 'brand_id, handoff_id, request_type, amount, items', 'producer_status' => 'active',
        'consumer_status' => 'registered for new bounded messages', 'exact_contract_match' => 'YES for new messages; historical blocked',
        'issue' => 'Historical rows have mixed approved/processing states and some blank keys.',
        'recommended_action' => 'Use canonical envelope version 1.0 for new messages; reconcile historical rows separately.'
    ),
    array(
        'event_key' => 'procurement.finance_approval.accepted', 'source_module' => 'procurement', 'target_module' => 'finance',
        'producer_file' => 'app/Models/Procurement/ProcurementFinanceModel.php', 'producer_method' => 'createFinanceErpRequest',
        'consumer_file' => 'app/Services/Integration/Consumers/FinanceInboundMessageConsumer.php', 'consumer_method' => 'consume',
        'schema_version' => 'legacy/blank or 1.0', 'source_reference_type' => 'proc_pm_finance_handoff', 'source_reference_id' => 'handoff_id',
        'idempotency_key' => 'MIR id fallback when missing', 'correlation_id' => 'MIR id fallback when missing',
        'required_payload_fields' => 'brand_id, handoff_id, decision/request status', 'producer_status' => 'historically used',
        'consumer_status' => 'registered for new bounded messages', 'exact_contract_match' => 'PARTIAL',
        'issue' => 'Accepted is used as both event meaning and queue lifecycle state in historical data.',
        'recommended_action' => 'Keep legacy alias but publish a versioned approval decision event with explicit decision field.'
    ),
    array(
        'event_key' => 'procurement.purchase_order.vendor_accepted', 'source_module' => 'procurement', 'target_module' => 'inventory',
        'producer_file' => 'app/Models/Procurement/ProcurementFinanceModel.php', 'producer_method' => 'pushPoToInventory',
        'consumer_file' => 'app/Models/Inventory/InventoryLogisticsModel.php', 'consumer_method' => 'consumeProcurementPurchaseOrderVendorAcceptedMIR',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'proc_pm_purchase_order', 'source_reference_id' => 'po_id',
        'idempotency_key' => 'not consistent historically', 'correlation_id' => 'ERP request/MIR fallback',
        'required_payload_fields' => 'brand_id, branch_id, po_id, po_no, vendor, items', 'producer_status' => 'active',
        'consumer_status' => 'existing consumer; not registered in new worker', 'exact_contract_match' => 'PARTIAL',
        'issue' => 'Existing consumer also updates MIR itself and current completed events have no matching inbound records.',
        'recommended_action' => 'Refactor to a target-only idempotent adapter after PO/inbound reconciliation in Phase 2.'
    ),
    array(
        'event_key' => 'inventory.purchase_order.receipt_updated', 'source_module' => 'inventory', 'target_module' => 'procurement',
        'producer_file' => 'app/Models/Inventory/InventoryLogisticsModel.php', 'producer_method' => 'emitInventoryPurchaseOrderReceiptUpdatedMIR',
        'consumer_file' => 'app/Models/Procurement/ProcurementFinanceModel.php', 'consumer_method' => 'syncInventoryStatusesFromErp (pull)',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'proc_pm_purchase_order', 'source_reference_id' => 'po_id',
        'idempotency_key' => 'producer-specific', 'correlation_id' => 'ERP request/MIR',
        'required_payload_fields' => 'brand_id, po_id, inbound_delivery_id, receipt status', 'producer_status' => 'active',
        'consumer_status' => 'pull/manual; no registered per-message worker', 'exact_contract_match' => 'NO',
        'issue' => 'No safe runtime adapter owns the Procurement status update.',
        'recommended_action' => 'Add idempotent Procurement receipt-status adapter after target reference rules are finalized.'
    ),
    array(
        'event_key' => 'procurement.vendor_invoice.received', 'source_module' => 'procurement', 'target_module' => 'finance',
        'producer_file' => 'app/Models/Procurement/ProcurementInvoiceModel.php', 'producer_method' => 'ensureFinanceInvoiceMir/createFinanceInvoiceMir',
        'consumer_file' => 'app/Services/Integration/Consumers/FinanceInboundMessageConsumer.php', 'consumer_method' => 'consume',
        'schema_version' => 'legacy/blank or 1.0', 'source_reference_type' => 'proc_pm_vendor_invoice', 'source_reference_id' => 'invoice_id',
        'idempotency_key' => 'MIR id fallback when missing', 'correlation_id' => 'ERP request/MIR fallback',
        'required_payload_fields' => 'brand_id, invoice_id, po_id, amount, invoice_type', 'producer_status' => 'active',
        'consumer_status' => 'registered for new bounded messages', 'exact_contract_match' => 'PARTIAL',
        'issue' => 'Four historical events remain pending and historical payload versioning is inconsistent.',
        'recommended_action' => 'Keep key; require schema 1.0, idempotency key, and target Finance request reference for new messages.'
    ),
    array(
        'event_key' => 'finance.bank_payment.bank_payment_paid', 'source_module' => 'finance', 'target_module' => 'procurement',
        'producer_file' => 'app/Services/finance/FinanceBankPaymentCallbackService.php', 'producer_method' => 'notifyPaymentStatus',
        'consumer_file' => 'none (legacy key is intentionally not registered)', 'consumer_method' => '',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'finance_bank_payment or proc_pm_vendor_invoice', 'source_reference_id' => 'payment/reference id',
        'idempotency_key' => 'missing historically', 'correlation_id' => 'missing historically',
        'required_payload_fields' => 'payment_request_no, status, bank_reference_no, module_reference', 'producer_status' => 'active legacy producer',
        'consumer_status' => 'unsupported by Procurement payment consumer', 'exact_contract_match' => 'NO',
        'issue' => 'Exact mismatch: Finance emits finance.bank_payment.* while Procurement accepts finance.vendor_payment.* or finance.vendor_invoice.*; payload may lack invoice_id.',
        'recommended_action' => 'Preserve as a legacy audit alias; also publish canonical finance.vendor_payment.* with invoice and correlation references.'
    ),
    array(
        'event_key' => 'finance.vendor_payment.paid', 'source_module' => 'finance', 'target_module' => 'procurement',
        'producer_file' => 'app/Services/finance/FinanceVendorCallbackMirService.php', 'producer_method' => 'publishPaymentStatus',
        'consumer_file' => 'app/Services/Integration/Consumers/ProcurementPaymentMessageConsumer.php', 'consumer_method' => 'consume',
        'schema_version' => '1.0', 'source_reference_type' => 'proc_pm_vendor_invoice', 'source_reference_id' => 'invoice_id',
        'idempotency_key' => 'finance:vendor_payment:<invoice>:<status>:<request>:<timestamp> (producer); MIR fallback accepted',
        'correlation_id' => 'erp_request_id/MIR fallback', 'required_payload_fields' => 'invoice_id, payment_status, paid_amount, paid_at, bank_reference_no',
        'producer_status' => 'implemented but not consistently invoked by bank callback', 'consumer_status' => 'registered for new bounded messages',
        'exact_contract_match' => 'YES', 'issue' => 'Canonical producer is not the sole bank-payment publication path and timestamp-based idempotency can duplicate.',
        'recommended_action' => 'Invoke canonical publisher from bank callback and use stable payment-id/status idempotency rather than a timestamp.'
    ),
    array(
        'event_key' => 'finance.vendor_invoice.<decision>', 'source_module' => 'finance', 'target_module' => 'procurement',
        'producer_file' => 'app/Services/finance/FinanceVendorCallbackMirService.php', 'producer_method' => 'publishInvoiceDecision',
        'consumer_file' => 'app/Services/Integration/Consumers/ProcurementPaymentMessageConsumer.php', 'consumer_method' => 'consume',
        'schema_version' => '1.0', 'source_reference_type' => 'proc_pm_vendor_invoice', 'source_reference_id' => 'invoice_id',
        'idempotency_key' => 'finance:vendor_invoice:<invoice>:<decision>:<request>:<timestamp>', 'correlation_id' => 'erp_request_id/MIR fallback',
        'required_payload_fields' => 'invoice_id, decision, match_status', 'producer_status' => 'implemented',
        'consumer_status' => 'registered for new bounded messages', 'exact_contract_match' => 'YES',
        'issue' => 'Timestamp-based idempotency is not stable across retries.', 'recommended_action' => 'Key idempotency by Finance decision record/version.'
    ),
    array(
        'event_key' => 'inventory.purchase_return_request.procurement_requested', 'source_module' => 'inventory', 'target_module' => 'procurement',
        'producer_file' => 'app/Models/Inventory/InventoryRequestsModel.php', 'producer_method' => 'purchase request/return handoff producer',
        'consumer_file' => 'app/Models/Procurement/ProcurementReturnModel.php', 'consumer_method' => 'incomingReturnRequests/manual intake',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'inventory_purchase_return', 'source_reference_id' => 'return request id',
        'idempotency_key' => 'not consistent', 'correlation_id' => 'ERP request/MIR',
        'required_payload_fields' => 'brand_id, return details, items, expected_resolution', 'producer_status' => 'active',
        'consumer_status' => 'manual/pull; not registered', 'exact_contract_match' => 'NO',
        'issue' => 'Five historical messages remain processing.', 'recommended_action' => 'Reconcile return cases before adding a worker adapter.'
    ),
    array(
        'event_key' => 'inventory.replacement.received', 'source_module' => 'inventory', 'target_module' => 'procurement',
        'producer_file' => 'app/Models/Inventory/InventoryLogisticsModel.php', 'producer_method' => 'emitInventoryReplacementReceivedMIR',
        'consumer_file' => 'app/Models/Procurement/ProcurementReturnModel.php', 'consumer_method' => 'replacement receipt update flow',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'proc_pm_purchase_return', 'source_reference_id' => 'return_id',
        'idempotency_key' => 'producer-specific', 'correlation_id' => 'ERP request/MIR',
        'required_payload_fields' => 'brand_id, return_id, received quantities, GRN reference', 'producer_status' => 'active',
        'consumer_status' => 'manual/pull; not registered', 'exact_contract_match' => 'NO',
        'issue' => 'Two historical messages remain pending.', 'recommended_action' => 'Reconcile replacement state before registering an idempotent adapter.'
    ),
    array(
        'event_key' => 'procurement.vendor_return.settlement_requested', 'source_module' => 'procurement', 'target_module' => 'finance',
        'producer_file' => 'app/Models/Procurement/ProcurementReturnModel.php', 'producer_method' => 'sendPrnToFinanceSettlement',
        'consumer_file' => 'app/Services/finance/FinanceModuleErpBridgeService.php', 'consumer_method' => 'importEnvelope',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'procurement_vendor_return', 'source_reference_id' => 'return_id',
        'idempotency_key' => 'not consistent', 'correlation_id' => 'ERP request/MIR',
        'required_payload_fields' => 'brand_id, return_id, resolution, amount, vendor', 'producer_status' => 'implemented',
        'consumer_status' => 'not registered in Phase 1 worker', 'exact_contract_match' => 'PARTIAL',
        'issue' => 'Return settlement paths still include direct Finance database logic.',
        'recommended_action' => 'Remove native cross-database path and register a versioned Finance settlement adapter in Phase 2.'
    ),
    array(
        'event_key' => 'finance.purchase_return.financial_status_updated', 'source_module' => 'finance', 'target_module' => 'procurement',
        'producer_file' => 'app/Services/finance/FinanceVendorSettlementCallbackMirService.php', 'producer_method' => 'publish',
        'consumer_file' => 'app/Models/Procurement/ProcurementReturnModel.php', 'consumer_method' => 'Finance settlement status pull/update',
        'schema_version' => 'legacy/blank', 'source_reference_type' => 'proc_pm_purchase_return', 'source_reference_id' => 'return_id',
        'idempotency_key' => 'producer-specific', 'correlation_id' => 'ERP request/MIR',
        'required_payload_fields' => 'return_id, settlement status, amount/reference', 'producer_status' => 'implemented with legacy alias',
        'consumer_status' => 'not registered', 'exact_contract_match' => 'NO',
        'issue' => 'No worker-owned Procurement callback adapter.', 'recommended_action' => 'Define canonical versioned return settlement response before enabling.'
    ),
);
$writeCsv('INTEGRATION_CONTRACT_MATRIX.csv', $contractHeaders, $contracts);

$gapHeaders = array(
    'source_record', 'source_status', 'message_event', 'message_status', 'target_record',
    'target_status', 'correlation_idempotency_reference', 'likely_reason', 'safe_repair_action',
    'replay_eligibility', 'blocker'
);

$stuck = array();
$stuckRows = $all($erp, "SELECT * FROM erp_module_integration_requests WHERE request_status IN ('pending','approved','processing','failed') ORDER BY id");
foreach ($stuckRows as $row) {
    $key = trim((string) $row['request_key']);
    $reason = $key === '' ? 'Missing event key; no deterministic consumer can be resolved.' : 'No continuously running legacy consumer or lifecycle acknowledgement.';
    $stuck[] = array(
        'source_record' => ($row['source_reference_type'] ?: $row['reference_type'] ?: 'MIR') . ':' . ($row['source_reference_id'] ?: $row['reference_id'] ?: $row['id']),
        'source_status' => 'approval=' . $row['approval_status'] . ';fulfillment=' . $row['fulfillment_status'] . ';payment=' . $row['payment_status'],
        'message_event' => $key !== '' ? $key : '(blank)', 'message_status' => $row['request_status'],
        'target_record' => ($row['target_reference_type'] ?: 'unresolved') . ':' . ($row['target_reference_id'] ?: ''),
        'target_status' => $row['target_reference_id'] ? 'reference_recorded' : 'not_recorded',
        'correlation_idempotency_reference' => ($row['correlation_id'] ?: 'mir-' . $row['id']) . ' / ' . ($row['idempotency_key'] ?: 'mir:' . $row['id']),
        'likely_reason' => $reason,
        'safe_repair_action' => 'Reconcile source and target records; assign a versioned contract and explicit consumer before any status repair.',
        'replay_eligibility' => 'NO', 'blocker' => 'Historical replay is disabled and target idempotency has not been proven.'
    );
}
$writeCsv('STUCK_MESSAGES.csv', $gapHeaders, $stuck);

$inbounds = $all($inv, "SELECT id,brand_id,delivery_no,reference_type,reference_id,inbound_status FROM inventory_inbound_deliveries WHERE source_module='procurement'");
$inboundByPo = array();
foreach ($inbounds as $row) {
    if ((int) $row['reference_id'] > 0) {
        $inboundByPo[(int) $row['reference_id']] = $row;
    }
}
$poGaps = array();
$pos = $all($proc, "SELECT id,brand_id,po_no,po_status,vendor_accept_status,inventory_send_status,inventory_sync_status,erp_inventory_request_id FROM proc_pm_purchase_orders ORDER BY id");
foreach ($pos as $po) {
    $id = (int) $po['id'];
    $inbound = isset($inboundByPo[$id]) ? $inboundByPo[$id] : null;
    if ($inbound && strtolower((string) $po['inventory_sync_status']) === 'completed') {
        continue;
    }
    $poGaps[] = array(
        'source_record' => 'proc_pm_purchase_orders:' . $id . ' (' . $po['po_no'] . ')',
        'source_status' => 'po=' . $po['po_status'] . ';vendor=' . $po['vendor_accept_status'] . ';send=' . $po['inventory_send_status'] . ';sync=' . $po['inventory_sync_status'],
        'message_event' => 'procurement.purchase_order.vendor_accepted',
        'message_status' => $po['erp_inventory_request_id'] ? 'MIR:' . $po['erp_inventory_request_id'] : 'not_correlated',
        'target_record' => $inbound ? 'inventory_inbound_deliveries:' . $inbound['id'] . ' (' . $inbound['delivery_no'] . ')' : 'missing',
        'target_status' => $inbound ? $inbound['inbound_status'] : 'missing',
        'correlation_idempotency_reference' => $po['erp_inventory_request_id'] ? 'MIR:' . $po['erp_inventory_request_id'] : '',
        'likely_reason' => $inbound ? 'PO sync state was not acknowledged after target creation.' : 'PO marked for Inventory but no current expected inbound matches PO id.',
        'safe_repair_action' => 'Verify historical PO payload and existing inbound aliases; link only after unique target match.',
        'replay_eligibility' => 'NO', 'blocker' => 'Recreating an inbound could duplicate stock receiving authority.'
    );
}
$writeCsv('PO_INVENTORY_SYNC_GAPS.csv', $gapHeaders, $poGaps);

$paymentGaps = array();
$callbackRows = $all($erp, "SELECT id,request_key,reference_id,request_status,correlation_id,idempotency_key FROM erp_module_integration_requests WHERE source_module='finance' AND target_module='procurement'");
$callbackByInvoice = array();
foreach ($callbackRows as $row) {
    $callbackByInvoice[(int) $row['reference_id']][] = $row;
}
$invoices = $all($proc, "SELECT id,brand_id,invoice_no,invoice_status,finance_payment_status,finance_integration_id,payment_reference_no,paid_amount,status FROM proc_pm_vendor_invoices WHERE status <> 'deleted' ORDER BY id");
foreach ($invoices as $invoice) {
    $id = (int) $invoice['id'];
    $callbacks = isset($callbackByInvoice[$id]) ? $callbackByInvoice[$id] : array();
    $canonical = false;
    foreach ($callbacks as $callback) {
        if (strpos(strtolower((string) $callback['request_key']), 'finance.vendor_') === 0) {
            $canonical = true;
        }
    }
    if ($canonical && strtolower((string) $invoice['finance_payment_status']) === 'paid') {
        continue;
    }
    $paymentGaps[] = array(
        'source_record' => 'proc_pm_vendor_invoices:' . $id . ' (' . $invoice['invoice_no'] . ')',
        'source_status' => 'invoice=' . $invoice['invoice_status'] . ';finance_payment=' . $invoice['finance_payment_status'],
        'message_event' => $callbacks ? implode('|', array_column($callbacks, 'request_key')) : 'missing canonical finance.vendor_payment.*',
        'message_status' => $callbacks ? implode('|', array_column($callbacks, 'request_status')) : 'missing',
        'target_record' => $invoice['finance_integration_id'] ? 'finance integration:' . $invoice['finance_integration_id'] : 'unlinked',
        'target_status' => $invoice['payment_reference_no'] ?: 'no payment reference',
        'correlation_idempotency_reference' => $invoice['finance_integration_id'] ?: '',
        'likely_reason' => 'Finance bank-payment event key/payload does not match the Procurement canonical consumer contract.',
        'safe_repair_action' => 'Match Finance payment to invoice/PO and publish one canonical versioned callback after approval.',
        'replay_eligibility' => 'NO', 'blocker' => 'Payment identity and duplicate-payment safety are not established.'
    );
}
$payments = $all($fin, "SELECT id,company_id,payment_number,payment_status,invoice_reference,erp_bridge_status,erp_request_id,erp_integration_request_id FROM finance_ap_vendor_payments WHERE deleted_at IS NULL AND erp_bridge_status <> 'linked' ORDER BY id");
foreach ($payments as $payment) {
    $paymentGaps[] = array(
        'source_record' => 'finance_ap_vendor_payments:' . $payment['id'] . ' (' . $payment['payment_number'] . ')',
        'source_status' => $payment['payment_status'] . ';bridge=' . $payment['erp_bridge_status'],
        'message_event' => 'missing canonical finance.vendor_payment.* link', 'message_status' => 'not_linked',
        'target_record' => $payment['invoice_reference'] ? 'invoice reference:' . $payment['invoice_reference'] : 'unresolved',
        'target_status' => 'unknown',
        'correlation_idempotency_reference' => ($payment['erp_request_id'] ?: '') . '/' . ($payment['erp_integration_request_id'] ?: ''),
        'likely_reason' => 'Vendor payment was created without ERP source/reference metadata.',
        'safe_repair_action' => 'Resolve invoice and payment identity read-only, then publish canonical callback exactly once.',
        'replay_eligibility' => 'NO', 'blocker' => 'No authoritative source invoice correlation.'
    );
}
$writeCsv('FINANCE_PAYMENT_WRITEBACK_GAPS.csv', $gapHeaders, $paymentGaps);

$returnGaps = array();
$returns = $all($proc, "SELECT id,brand_id,return_no,return_status,prn_status,physical_return_status,financial_settlement_status,replacement_status,inventory_sync_status,finance_sync_status,erp_request_id,inventory_replacement_erp_request_id,status FROM proc_pm_purchase_returns WHERE status <> 'deleted' ORDER BY id");
foreach ($returns as $return) {
    if (in_array(strtolower((string) $return['return_status']), array('closed','cancelled','rejected'), true)
        && strtolower((string) $return['inventory_sync_status']) === 'completed') {
        continue;
    }
    $returnGaps[] = array(
        'source_record' => 'proc_pm_purchase_returns:' . $return['id'] . ' (' . $return['return_no'] . ')',
        'source_status' => 'return=' . $return['return_status'] . ';physical=' . $return['physical_return_status'] . ';financial=' . $return['financial_settlement_status'] . ';replacement=' . $return['replacement_status'],
        'message_event' => 'return/replacement/settlement event family',
        'message_status' => 'inventory_sync=' . $return['inventory_sync_status'] . ';finance_sync=' . $return['finance_sync_status'],
        'target_record' => 'erp_request:' . ($return['erp_request_id'] ?: '') . ';replacement_mir:' . ($return['inventory_replacement_erp_request_id'] ?: ''),
        'target_status' => 'not reconciled',
        'correlation_idempotency_reference' => ($return['erp_request_id'] ?: '') . '/' . ($return['inventory_replacement_erp_request_id'] ?: ''),
        'likely_reason' => 'Return, replacement and Finance settlement use mixed direct DB, pull and MIR paths.',
        'safe_repair_action' => 'Reconcile PRN, physical movement, replacement receipt and Finance settlement as one case before any replay.',
        'replay_eligibility' => 'NO', 'blocker' => 'Could duplicate stock-out, replacement receipt, refund or credit note.'
    );
}
$writeCsv('RETURN_REPLACEMENT_GAPS.csv', $gapHeaders, $returnGaps);

$mismatches = array();
foreach ($poGaps as $row) {
    $mismatches[] = $row;
}
foreach ($payments as $payment) {
    $mismatches[] = array(
        'source_record' => 'finance_ap_vendor_payments:' . $payment['id'],
        'source_status' => $payment['payment_status'], 'message_event' => 'ERP payment callback',
        'message_status' => $payment['erp_bridge_status'], 'target_record' => $payment['invoice_reference'] ?: 'missing',
        'target_status' => 'unknown', 'correlation_idempotency_reference' => ($payment['erp_request_id'] ?: '') . '/' . ($payment['erp_integration_request_id'] ?: ''),
        'likely_reason' => 'Finance payment status exists but ERP bridge state is not linked.',
        'safe_repair_action' => 'Resolve source invoice and canonical callback identity.',
        'replay_eligibility' => 'NO', 'blocker' => 'Unproven invoice/payment identity.'
    );
}
$completedPending = $all($erp, "SELECT id,source_module,target_module,request_key,request_status,approval_status,fulfillment_status,payment_status,correlation_id,idempotency_key FROM erp_module_integration_requests WHERE request_status='completed' AND (fulfillment_status='pending' OR payment_status='pending') ORDER BY id");
foreach ($completedPending as $row) {
    $mismatches[] = array(
        'source_record' => 'MIR:' . $row['id'] . ' ' . $row['source_module'] . '->' . $row['target_module'],
        'source_status' => 'request=' . $row['request_status'], 'message_event' => $row['request_key'],
        'message_status' => 'approval=' . $row['approval_status'] . ';fulfillment=' . $row['fulfillment_status'] . ';payment=' . $row['payment_status'],
        'target_record' => 'not verified', 'target_status' => 'generic lifecycle incomplete',
        'correlation_idempotency_reference' => ($row['correlation_id'] ?: 'mir-' . $row['id']) . '/' . ($row['idempotency_key'] ?: 'mir:' . $row['id']),
        'likely_reason' => 'Queue request_status was completed without advancing generic fulfillment/payment lifecycle fields.',
        'safe_repair_action' => 'Define event-specific terminal fields; do not bulk-update generic statuses.',
        'replay_eligibility' => 'NO', 'blocker' => 'Completed target effect may already exist.'
    );
}
$writeCsv('MODULE_STATE_MISMATCHES.csv', $gapHeaders, $mismatches);

echo json_encode(array(
    'output_dir' => $outputDir,
    'contract_rows' => count($contracts),
    'stuck_rows' => count($stuck),
    'po_inventory_gap_rows' => count($poGaps),
    'payment_gap_rows' => count($paymentGaps),
    'return_gap_rows' => count($returnGaps),
    'module_mismatch_rows' => count($mismatches),
), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
