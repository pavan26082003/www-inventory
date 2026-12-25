<?php
require __DIR__ . '/../../system/Test/bootstrap.php';
$service = new \App\Services\finance\FinanceVendorRefundReceiptService();
$service->ensureSchema();
$ctx = $service->getSettlementContext(1, 7);
echo json_encode(array(
    'success' => $ctx['success'] ?? false,
    'prn' => $ctx['prn']['return_no'] ?? null,
    'original_payment' => $ctx['original_bank_payment'] ?? array(),
    'suggested_account' => $ctx['suggested_receive_to_account'] ?? null,
    'invoices' => array_map(function ($i) {
        return array('id' => $i['id'], 'invoice_no' => $i['invoice_no'], 'balance' => $i['balance_amount']);
    }, $ctx['vendor_invoices'] ?? array()),
), JSON_PRETTY_PRINT);
