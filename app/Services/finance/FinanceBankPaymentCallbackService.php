<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Bank payment workflow: module status is written to erp_db.
 * Direct HTTP is reserved for bank gateway only (FINANCE_BANK_GATEWAY_URL).
 */
class FinanceBankPaymentCallbackService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    protected $logTable = 'finance_api_request_logs';

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    public function notifyPaymentStatus(array $paymentRow, $eventName = 'bank_payment_paid')
    {
        $meta = $this->resolveCallbackMeta($paymentRow);
        $moduleReference = $this->resolveModuleReferenceFromPayment($paymentRow);
        $sourceModule = (string) ($moduleReference['source_module'] ?? ($paymentRow['source_module'] ?? 'finance'));
        $targetModule = (string) ($moduleReference['target_module'] ?? ($meta['callback_module'] ?? $sourceModule));
        $referenceType = (string) ($moduleReference['reference_type'] ?? 'finance_bank_payment');
        $referenceId = (int) ($moduleReference['reference_id'] ?? ($paymentRow['id'] ?? 0));
        $payload = array(
            'event' => (string) $eventName,
            'source_module' => 'finance',
            'target_module' => $targetModule,
            'payment_request_no' => (string) ($paymentRow['payment_request_no'] ?? ''),
            'source_ref_no' => (string) ($paymentRow['source_ref_no'] ?? ''),
            'callback_reference' => (string) ($meta['callback_reference'] ?? ''),
            'amount' => round((float) ($paymentRow['amount'] ?? 0), 2),
            'currency' => 'INR',
            'status' => (string) ($paymentRow['status'] ?? ''),
            'bank_reference_no' => (string) ($paymentRow['bank_reference_no'] ?? ''),
            'voucher_no' => (string) ($paymentRow['voucher_no'] ?? ''),
            'voucher_id' => !empty($paymentRow['voucher_id']) ? (int) $paymentRow['voucher_id'] : null,
            'paid_at' => (string) ($paymentRow['paid_at'] ?? date('Y-m-d H:i:s')),
            'payee_name' => (string) ($paymentRow['payee_name'] ?? ''),
            'event_type' => (string) ($paymentRow['event_type'] ?? ''),
            'module_reference' => $moduleReference,
        );

        $erpResult = (new FinanceErpBridgeService())->recordOutboundEvent(
            'finance',
            $targetModule,
            array(
                'request_key' => 'finance.bank_payment.' . strtolower((string) $eventName),
                'erp_request_id' => (int) ($moduleReference['erp_request_id'] ?? 0),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'company_id' => (int) ($paymentRow['company_id'] ?? 0),
                'brand_id' => (int) ($moduleReference['brand_id'] ?? ($paymentRow['company_id'] ?? 0)),
                'request_status' => (string) ($paymentRow['status'] ?? 'paid'),
                'event_title' => 'Finance bank payment ' . str_replace('_', ' ', (string) $eventName),
                'payload' => $payload,
            )
        );

        $bankGatewayResult = $this->notifyBankGateway($paymentRow, $payload, $eventName);

        // Keep Accounts Payable paid_amount in sync when bank payment is marked paid.
        // Bill-wise AP payment batches are applied via FinanceApPaymentRunService (authoritative).
        $payableSync = array();
        $apBatchSync = array();
        try {
            $apBatchSync = $this->applyApPaymentBatchFromBank($paymentRow);
        } catch (\Throwable $e) {
            $apBatchSync = array('success' => false, 'message' => $e->getMessage());
            log_message('error', 'AP payment batch bank sync failed: ' . $e->getMessage());
        }
        try {
            $statusLower = strtolower((string) ($paymentRow['status'] ?? ''));
            if ($statusLower === 'paid' && empty($apBatchSync['handled'])) {
                $payableSync = $this->applyPaidAmountToPayable($paymentRow);
            }
        } catch (\Throwable $e) {
            $payableSync = array('success' => false, 'message' => $e->getMessage());
            log_message('error', 'AP payable paid sync failed: ' . $e->getMessage());
        }

        // Universal ERP Bridge response for source modules like HRMS.
        // This is the important automatic write-back that makes HRMS move from
        // Finance Processing -> Paid after Finance marks a payment as paid.
        $erpUniversalResult = $this->notifyErpUniversalResponse($paymentRow, $payload, $moduleReference, $meta);

        // For HRMS/universal payroll, the important success condition is the
        // Universal ERP response itself. The older direct erp_db bridge update may
        // say success even when erp_requests.payment_status is still pending.
        $isUniversalTarget = strtolower((string) $targetModule) === 'hrms'
            || !empty($erpUniversalResult['erp_request_no'])
            || !empty($moduleReference['erp_request_id']);
        $universalSuccess = !empty($erpUniversalResult['success']);
        $legacySuccess = !empty($erpResult['updated']);
        $finalSuccess = $isUniversalTarget ? $universalSuccess : ($legacySuccess || $universalSuccess);

        $result = array(
            'sent' => $finalSuccess,
            'skipped' => !$finalSuccess,
            'success' => $finalSuccess,
            'via' => 'erp_universal_api_first',
            'erp_bridge' => $erpResult,
            'erp_universal_response' => $erpUniversalResult,
            'bank_gateway' => $bankGatewayResult,
            'payable_sync' => $payableSync,
            'ap_payment_batch_sync' => $apBatchSync,
            'source_module' => $targetModule,
            'module_reference' => $moduleReference,
        );

        // Build payment receipt rows after a paid callback. This is deliberately
        // non-blocking: receipt sync failure must never hide payment queues or
        // break JSON responses in the Banking module.
        $receiptSync = array('skipped' => true, 'reason' => 'Payment is not paid.');
        if (strtolower((string) ($paymentRow['status'] ?? '')) === 'paid') {
            try {
                $receiptSync = (new \App\Services\finance\FinanceBankPaymentReceiptService($this->db))->syncPayment($paymentRow);
            } catch (\Throwable $e) {
                $receiptSync = array('success' => false, 'message' => $e->getMessage());
            }
        }
        $result['receipt_sync'] = $receiptSync;

        $this->persistCallbackResult((int) ($paymentRow['id'] ?? 0), $result);
        $this->logOutbound($paymentRow, $payload, $result, $eventName);

        $procSync = $this->syncProcurementInvoicePayment($moduleReference, $paymentRow, $payload);
        $result['procurement_sync'] = $procSync;
        if (!empty($procSync['updated'])) {
            $result['success'] = true;
        }

        return $result;
    }

    /**
     * Apply Banking Paid/Failed onto bill-wise AP payment batches.
     * Invoice balances update only through Applied allocations after Paid.
     *
     * @param array $paymentRow
     * @return array<string,mixed>
     */
    protected function applyApPaymentBatchFromBank(array $paymentRow)
    {
        $companyId = (int) ($paymentRow['company_id'] ?? 0);
        $bankRequestId = (int) ($paymentRow['id'] ?? 0);
        $sourceType = strtolower(trim((string) ($paymentRow['source_type'] ?? '')));
        $sourceModule = strtolower(trim((string) ($paymentRow['source_module'] ?? '')));
        $status = strtolower(trim((string) ($paymentRow['status'] ?? '')));

        if ($companyId <= 0 || !$this->db->tableExists('finance_ap_payment_batches')) {
            return array('handled' => false, 'skipped' => true, 'reason' => 'No AP payment batch tables.');
        }

        $batchId = 0;
        if (in_array($sourceType, array('ap_payment_batch', 'finance_ap_payment_batch'), true)
            || in_array($sourceModule, array('accounts-payable', 'ap_payment_batch'), true)
        ) {
            $batchId = (int) ($paymentRow['source_id'] ?? 0);
        }
        if ($batchId <= 0 && $bankRequestId > 0) {
            $found = $this->db->table('finance_ap_payment_batches')
                ->select('id')
                ->where('company_id', $companyId)
                ->groupStart()
                    ->where('banking_request_id', $bankRequestId)
                    ->orWhere('bank_payment_request_id', $bankRequestId)
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
            $batchId = (int) ($found['id'] ?? 0);
        }
        if ($batchId <= 0) {
            return array('handled' => false, 'skipped' => true, 'reason' => 'Not linked to an AP payment batch.');
        }

        $svc = new FinanceApPaymentRunService();
        if ($status === 'paid' || $status === 'completed') {
            $result = $svc->applyBankPaid($companyId, $batchId, array(
                'paid_amount' => (float) ($paymentRow['amount'] ?? ($paymentRow['payment_amount'] ?? 0)),
                'bank_paid_amount' => (float) ($paymentRow['amount'] ?? 0),
                'utr' => (string) ($paymentRow['bank_reference_no'] ?? ($paymentRow['bank_utr'] ?? '')),
                'bank_reference' => (string) ($paymentRow['bank_reference_no'] ?? ''),
                'paid_at' => (string) ($paymentRow['paid_at'] ?? date('Y-m-d H:i:s')),
                'voucher_id' => !empty($paymentRow['voucher_id']) ? (int) $paymentRow['voucher_id'] : 0,
            ), (int) ($paymentRow['updated_by'] ?? ($paymentRow['created_by'] ?? 0)));
            $result['handled'] = true;
            return $result;
        }
        if (in_array($status, array('failed', 'cancelled', 'canceled'), true)) {
            $result = $svc->applyBankFailed(
                $companyId,
                $batchId,
                (string) ($paymentRow['failure_reason'] ?? ($paymentRow['remarks'] ?? 'Banking failed')),
                (int) ($paymentRow['updated_by'] ?? ($paymentRow['created_by'] ?? 0))
            );
            return array('handled' => true, 'batch' => $result, 'status' => $status);
        }

        return array('handled' => false, 'skipped' => true, 'reason' => 'Status ' . $status . ' does not apply allocations.');
    }

    /**
     * Apply a paid bank payment onto finance_ap_payables / purchase invoices
     * using source_ref_no or callback_reference (typically FIN-REQ-*).
     *
     * @param array $paymentRow
     * @return array<string,mixed>
     */
    protected function applyPaidAmountToPayable(array $paymentRow)
    {
        $companyId = (int) ($paymentRow['company_id'] ?? 0);
        $amount = round((float) ($paymentRow['amount'] ?? 0), 2);
        if ($companyId <= 0 || $amount <= 0 || !$this->db->tableExists('finance_ap_payables')) {
            return array('success' => false, 'updated' => 0, 'message' => 'Nothing to apply.');
        }

        $refs = array();
        foreach (array('source_ref_no', 'callback_reference') as $key) {
            $val = trim((string) ($paymentRow[$key] ?? ''));
            if ($val !== '') {
                $refs[$val] = true;
            }
        }
        if (empty($refs)) {
            return array('success' => false, 'updated' => 0, 'message' => 'No invoice/source reference on payment.');
        }

        $updated = 0;
        $now = date('Y-m-d H:i:s');
        foreach (array_keys($refs) as $invoiceNo) {
            $payable = $this->db->table('finance_ap_payables')
                ->select('id, total_amount, paid_amount')
                ->where('company_id', $companyId)
                ->where('invoice_number', $invoiceNo)
                ->where('deleted_at', null)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if (empty($payable['id'])) {
                continue;
            }

            // Recompute from all paid bank payments for this invoice (idempotent).
            $paidSum = 0.0;
            if ($this->db->tableExists('finance_bank_payment_requests')) {
                $payRows = $this->db->table('finance_bank_payment_requests')
                    ->select('amount')
                    ->where('company_id', $companyId)
                    ->whereIn('status', array('paid', 'completed'))
                    ->groupStart()
                        ->where('source_ref_no', $invoiceNo)
                        ->orWhere('callback_reference', $invoiceNo)
                    ->groupEnd()
                    ->get()
                    ->getResultArray();
                foreach ($payRows as $pr) {
                    $paidSum += (float) ($pr['amount'] ?? 0);
                }
            }
            if ($paidSum <= 0) {
                $paidSum = $amount;
            }

            $total = (float) ($payable['total_amount'] ?? 0);
            $paid = round(min($paidSum, $total > 0 ? $total : $paidSum), 2);
            $balance = round(max(0, $total - $paid), 2);
            $status = $balance <= 0.009 ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Open');

            $this->db->table('finance_ap_payables')
                ->where('id', (int) $payable['id'])
                ->update(array(
                    'paid_amount' => $paid,
                    'balance_due' => $balance,
                    'payable_status' => $status,
                    'payment_request_no' => (string) ($paymentRow['payment_request_no'] ?? ''),
                    'updated_at' => $now,
                ));

            if ($this->db->tableExists('finance_ap_purchase_invoices')) {
                $this->db->table('finance_ap_purchase_invoices')
                    ->where('company_id', $companyId)
                    ->where('invoice_number', $invoiceNo)
                    ->where('deleted_at', null)
                    ->update(array(
                        'paid_amount' => $paid,
                        'balance_due' => $balance,
                        'invoice_status' => $status === 'Paid' ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Open'),
                        'updated_at' => $now,
                    ));
            }
            $updated++;
        }

        return array('success' => $updated > 0, 'updated' => $updated);
    }

    /**
     * After bank payment is recorded in erp_db, pull status into procurement invoices
     * so Vendor Invoices and Inventory inbound visibility update without manual sync.
     */
    protected function syncProcurementInvoicePayment(array $moduleReference, array $paymentRow, array $payload)
    {
        $referenceType = strtolower(trim((string) ($moduleReference['reference_type'] ?? '')));
        $referenceId = (int) ($moduleReference['reference_id'] ?? 0);
        $brandId = (int) ($moduleReference['brand_id'] ?? ($paymentRow['company_id'] ?? 0));
        $paymentStatus = strtolower(trim((string) ($paymentRow['status'] ?? '')));

        if ($referenceType !== 'proc_pm_vendor_invoice' || $referenceId <= 0) {
            return array('skipped' => true, 'reason' => 'Not a procurement vendor invoice reference.');
        }

        if (!in_array($paymentStatus, array('paid', 'failed', 'sent_to_bank', 'ready', 'rejected'), true)) {
            return array('skipped' => true, 'reason' => 'Payment status does not require procurement sync.');
        }

        $hint = array(
            'status' => $paymentStatus,
            'bank_reference_no' => (string) ($paymentRow['bank_reference_no'] ?? ''),
            'voucher_no' => (string) ($paymentRow['voucher_no'] ?? ''),
            'paid_at' => (string) ($paymentRow['paid_at'] ?? date('Y-m-d H:i:s')),
            'amount' => round((float) ($paymentRow['amount'] ?? 0), 2),
            'payment_request_no' => (string) ($paymentRow['payment_request_no'] ?? ''),
        );

        // Always publish MIR callback (Procurement/Inventory consumers apply locally).
        $mirResult = array();
        try {
            $callback = new FinanceVendorCallbackMirService();
            $mirResult = $callback->publishPaymentStatus(array(
                'brand_id' => $brandId,
                'company_id' => $brandId,
                'invoice_id' => $referenceId,
                'erp_request_id' => (int) ($moduleReference['erp_request_id'] ?? 0),
                'payment_status' => $paymentStatus === 'failed' ? 'failed' : $paymentStatus,
                'bank_reference_no' => $hint['bank_reference_no'],
                'paid_at' => $hint['paid_at'],
                'amount' => $hint['amount'],
                'po_id' => (int) ($moduleReference['po_id'] ?? 0),
                'invoice_no' => (string) ($moduleReference['request_no'] ?? ''),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Finance payment MIR callback failed: ' . $e->getMessage());
        }

        if (\Config\ErpIntegration::apiOnly()) {
            return array(
                'success' => true,
                'updated' => false,
                'mir_only' => true,
                'mir' => $mirResult,
                'message' => 'Payment status published via MIR (api-only; no direct procurement_db write).',
            );
        }

        try {
            $invoiceModel = new \App\Models\Procurement\ProcurementInvoiceModel();
            $result = $invoiceModel->syncInvoicePaymentStatusFromFinance($referenceId, $brandId, $hint);
            if (is_array($result)) {
                $result['mir'] = $mirResult;
            }
            return $result;
        } catch (\Throwable $e) {
            $native = ProcurementPaymentWritebackNative::applyInvoicePaymentStatus($referenceId, $brandId, $hint);
            if (is_array($native)) {
                $native['mir'] = $mirResult;
            }
            return $native;
        }
    }

    protected function resolveModuleReferenceFromPayment(array $paymentRow)
    {
        $financeRequest = array();
        $payloadData = json_decode((string) ($paymentRow['payload_json'] ?? ''), true);
        if (is_array($payloadData) && !empty($payloadData['finance_request']) && is_array($payloadData['finance_request'])) {
            $financeRequest = $payloadData['finance_request'];
        }

        $financeRequestId = (int) ($paymentRow['finance_request_id'] ?? ($financeRequest['id'] ?? 0));
        if ($financeRequestId <= 0 && trim((string) ($paymentRow['source_ref_no'] ?? '')) !== '' && $this->db->tableExists('finance_requests')) {
            try {
                $sourceRef = trim((string) $paymentRow['source_ref_no']);
                $frRow = $this->db->table('finance_requests')
                    ->where('request_code', $sourceRef)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (!empty($frRow)) {
                    $financeRequestId = (int) ($frRow['id'] ?? 0);
                    if (empty($financeRequest)) {
                        $financeRequest = $frRow;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $reference = array(
            'finance_request_id' => $financeRequestId,
            'source_module' => strtolower((string) ($financeRequest['source_module'] ?? ($paymentRow['source_module'] ?? 'procurement'))),
            'target_module' => strtolower((string) ($financeRequest['source_module'] ?? ($paymentRow['source_module'] ?? 'procurement'))),
            'reference_type' => (string) ($financeRequest['reference_type'] ?? ''),
            'reference_id' => (int) ($financeRequest['reference_id'] ?? 0),
            'erp_request_id' => (int) ($financeRequest['erp_request_id'] ?? ($financeRequest['original_erp_request_id'] ?? 0)),
            'request_no' => (string) ($financeRequest['request_code'] ?? ($financeRequest['request_no'] ?? '')),
            'brand_id' => (int) ($paymentRow['company_id'] ?? 0),
        );

        if ($financeRequestId > 0) {
            try {
                if ($reference['reference_type'] === '' || $reference['reference_id'] <= 0) {
                    $frRow = $this->db->table('finance_requests')
                        ->where('id', $financeRequestId)
                        ->get(1)
                        ->getRowArray();
                    if (!empty($frRow)) {
                        if ($reference['reference_type'] === '' && !empty($frRow['reference_type'])) {
                            $reference['reference_type'] = (string) $frRow['reference_type'];
                        }
                        if ($reference['reference_id'] <= 0 && !empty($frRow['reference_id'])) {
                            $reference['reference_id'] = (int) $frRow['reference_id'];
                        }
                    }
                }

                $bridge = $this->db->table('finance_module_bridge_requests')
                    ->where('finance_request_id', $financeRequestId)
                    ->where('reference_type', 'proc_pm_vendor_invoice')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (empty($bridge)) {
                    $bridge = $this->db->table('finance_module_bridge_requests')
                        ->where('finance_request_id', $financeRequestId)
                        ->orderBy('id', 'DESC')
                        ->get(1)
                        ->getRowArray();
                }
                if (!empty($bridge)) {
                    if (!empty($bridge['source_module'])) {
                        $reference['source_module'] = strtolower((string) $bridge['source_module']);
                        $reference['target_module'] = strtolower((string) $bridge['source_module']);
                    }
                    if (!empty($bridge['reference_type'])) {
                        $reference['reference_type'] = (string) $bridge['reference_type'];
                    }
                    if (!empty($bridge['reference_id'])) {
                        $reference['reference_id'] = (int) $bridge['reference_id'];
                    }
                    if (!empty($bridge['erp_request_id'])) {
                        $reference['erp_request_id'] = (int) $bridge['erp_request_id'];
                    }
                    if (!empty($bridge['request_no'])) {
                        $reference['request_no'] = (string) $bridge['request_no'];
                    }
                    if (!empty($bridge['brand_id'])) {
                        $reference['brand_id'] = (int) $bridge['brand_id'];
                    }
                }
            } catch (\Throwable $e) {
                // Keep the payload-derived reference when bridge lookup is not available.
            }
        }

        if ($reference['reference_type'] === '' || $reference['reference_id'] <= 0) {
            $reference['reference_type'] = 'finance_bank_payment';
            $reference['reference_id'] = (int) ($paymentRow['id'] ?? 0);
        }

        return $reference;
    }

    /**
     * Post final payment result to the ERP Universal Bridge response endpoint.
     * Source modules such as HRMS read this response through /API/V1/erp/responses.php.
     */
    protected function notifyErpUniversalResponse(array $paymentRow, array $payload, array $moduleReference, array $meta)
    {
        $erpRequestNo = $this->resolveUniversalErpRequestNo($paymentRow, $payload, $moduleReference, $meta);
        if ($erpRequestNo === '') {
            return array(
                'sent' => false,
                'skipped' => true,
                'success' => false,
                'reason' => 'No ERP universal request number found. Expected callback_reference or request_no like ERP-REQ-...',
            );
        }

        $requestInfo = $this->fetchUniversalErpRequest($erpRequestNo);
        $requestData = isset($requestInfo['data']) && is_array($requestInfo['data']) ? $requestInfo['data'] : array();
        $correlationId = (string) ($requestData['correlation_id'] ?? $payload['correlation_id'] ?? ('ERP-CORR-' . $erpRequestNo));

        $targetModule = strtolower(trim((string) ($moduleReference['target_module'] ?? $moduleReference['source_module'] ?? $meta['callback_module'] ?? $paymentRow['source_module'] ?? '')));
        if ($targetModule === '' || $targetModule === 'finance') {
            $targetModule = strtolower(trim((string) ($requestData['source_module'] ?? $meta['callback_module'] ?? '')));
        }
        if ($targetModule === '') {
            $targetModule = 'hrms';
        }

        $status = strtolower(trim((string) ($paymentRow['status'] ?? $payload['status'] ?? 'paid')));
        $isPaid = $status === 'paid';
        $isFailed = in_array($status, array('failed', 'rejected', 'cancelled'), true);
        $requestStatus = $isPaid ? 'completed' : ($isFailed ? 'failed' : 'processing');
        $fulfillmentStatus = $isPaid ? 'completed' : ($isFailed ? 'failed' : 'in_progress');
        $paymentStatus = $isPaid ? 'paid' : ($isFailed ? 'failed' : ($status !== '' ? $status : 'processing'));

        $paymentRequestNo = (string) ($paymentRow['payment_request_no'] ?? $payload['payment_request_no'] ?? '');
        $voucherNo = (string) ($paymentRow['voucher_no'] ?? $payload['voucher_no'] ?? '');
        $receiptNo = $this->resolveReceiptNo($paymentRow, $payload);
        $paidAt = (string) ($paymentRow['paid_at'] ?? $payload['paid_at'] ?? date('Y-m-d H:i:s'));
        $paidAmount = round((float) ($paymentRow['amount'] ?? $payload['amount'] ?? 0), 2);
        $bankRef = (string) ($paymentRow['bank_reference_no'] ?? $payload['bank_reference_no'] ?? '');
        $employeePayments = $this->financeWorkflowBuildEmployeePaymentsForUniversalResponse($paymentRow, $erpRequestNo);

        $documents = array();
        if ($isPaid) {
            $filePath = (string) ($paymentRow['receipt_file_path'] ?? $payload['receipt_file_path'] ?? '');
            if ($filePath === '' && $receiptNo !== '') {
                $uploaderId = (int) ($paymentRow['created_by'] ?? $paymentRow['paid_by'] ?? 0);
                if ($uploaderId <= 0) {
                    $uploaderId = (int) (getenv('FINANCE_SYSTEM_USER_ID') ?: 177);
                }
                $storage = new FinanceUserFilesStorage();
                $filePath = $storage->buildReceiptRelativePath($uploaderId, $receiptNo);
            }
            $documents[] = array(
                'document_type' => 'payment_receipt',
                'document_no' => $receiptNo,
                'file_name' => $receiptNo !== '' ? ($receiptNo . '.pdf') : '',
                'file_path' => $filePath,
                'mime_type' => 'application/pdf',
                'uploaded_by_module' => 'finance',
                'uploaded_by_user_id' => (int) (getenv('FINANCE_SYSTEM_USER_ID') ?: 177),
                'visibility' => 'source_and_target',
            );
        }

        $universalPayload = array(
            'schema_version' => 'erp.universal.response.v1',
            'identity' => array(
                'erp_request_no' => $erpRequestNo,
                'correlation_id' => $correlationId,
            ),
            'routing' => array(
                'source_module' => 'finance',
                'target_module' => $targetModule,
                'response_key' => 'finance.' . $targetModule . '.payment.completed',
            ),
            'result' => array(
                'success' => $isPaid,
                'request_status' => $requestStatus,
                'approval_status' => $isPaid ? 'approved' : ((string) ($requestData['approval_status'] ?? 'approved')),
                'fulfillment_status' => $fulfillmentStatus,
                'payment_status' => $paymentStatus,
                'document_status' => !empty($documents) ? 'attached' : 'not_required',
                'attachment_status' => 'not_required',
                'message' => $isPaid ? 'Payment completed successfully.' : 'Payment status updated by Finance.',
            ),
            'module_result' => array(
                'local_records' => array(
                    array(
                        'module' => 'finance',
                        'reference_type' => 'finance_bank_payment',
                        'reference_id' => (int) ($paymentRow['id'] ?? 0),
                        'reference_no' => $paymentRequestNo,
                        'link_type' => 'payment',
                    ),
                    array(
                        'module' => 'finance',
                        'reference_type' => 'voucher',
                        'reference_id' => !empty($paymentRow['voucher_id']) ? (int) $paymentRow['voucher_id'] : null,
                        'reference_no' => $voucherNo,
                        'link_type' => 'accounting',
                    ),
                    array(
                        'module' => 'finance',
                        'reference_type' => 'payment_receipt',
                        'reference_id' => null,
                        'reference_no' => $receiptNo,
                        'link_type' => 'receipt',
                    ),
                ),
            ),
            'payment' => array(
                'payment_status' => $paymentStatus,
                'payment_request_no' => $paymentRequestNo,
                'receipt_no' => $receiptNo,
                'utr_no' => $bankRef,
                'bank_reference_no' => $bankRef,
                'paid_amount' => $paidAmount,
                'employee_credit_count' => count($employeePayments),
                'paid_at' => $paidAt,
            ),
            'employee_payments' => $employeePayments,
            'documents' => $documents,
            'metadata' => array(
                'processed_by_module' => 'finance',
                'processed_by_user_id' => (int) (getenv('FINANCE_SYSTEM_USER_ID') ?: 177),
                'processed_at' => date('Y-m-d H:i:s'),
                'auto_posted_by' => 'FinanceBankPaymentCallbackService',
            ),
        );

        $url = $this->erpUniversalBaseUrl() . '/respond.php?erp_request_no=' . rawurlencode($erpRequestNo);
        $result = $this->postJsonToErp($url, $universalPayload);
        $result['erp_request_no'] = $erpRequestNo;
        $result['target_module'] = $targetModule;
        $result['payload'] = $universalPayload;
        return $result;
    }

    protected function financeWorkflowBuildEmployeePaymentsForUniversalResponse(array $paymentRow, string $erpRequestNo): array
    {
        $payments = array();
        try {
            $receiptService = new \App\Services\finance\FinanceBankPaymentReceiptService($this->db);
            if (strtolower((string)($paymentRow['status'] ?? '')) === 'paid') {
                $receiptService->syncPayment($paymentRow);
            }
        } catch (\Throwable $e) {
        }

        try {
            if (!$this->db->tableExists('finance_bank_payment_receipts')) {
                return array();
            }
            $builder = $this->db->table('finance_bank_payment_receipts')
                ->where('bank_payment_id', (int)($paymentRow['id'] ?? 0))
                ->where('receipt_type', 'individual')
                ->orderBy('id', 'ASC');
            $rows = $builder->get()->getResultArray();
            foreach ($rows as $row) {
                $payments[] = array(
                    'employee_id' => !empty($row['payee_id']) ? (int)$row['payee_id'] : null,
                    'employee_code' => (string)($row['payee_code'] ?? ''),
                    'employee_name' => (string)($row['payee_name'] ?? ''),
                    'department_name' => (string)($row['department_name'] ?? ''),
                    'designation' => (string)($row['designation'] ?? ''),
                    'amount' => round((float)($row['amount'] ?? 0), 2),
                    'payment_mode' => (string)($row['payment_mode'] ?? 'NEFT'),
                    'account_number_masked' => (string)($row['beneficiary_account_no'] ?? ''),
                    'ifsc_code' => (string)($row['beneficiary_ifsc'] ?? ''),
                    'utr_no' => (string)($row['utr_no'] ?? $row['bank_reference_no'] ?? ''),
                    'bank_reference_no' => (string)($row['bank_reference_no'] ?? ''),
                    'payment_status' => (string)($row['payment_status'] ?? 'paid'),
                    'receipt_no' => (string)($row['receipt_no'] ?? ''),
                    'parent_receipt_no' => (string)($row['parent_receipt_no'] ?? ''),
                    'paid_at' => (string)($row['paid_at'] ?? ($paymentRow['paid_at'] ?? date('Y-m-d H:i:s'))),
                );
            }
        } catch (\Throwable $e) {
            return array();
        }

        return $payments;
    }

    protected function resolveUniversalErpRequestNo(array $paymentRow, array $payload, array $moduleReference, array $meta)
    {
        $candidates = array(
            $paymentRow['erp_request_no'] ?? '',
            $paymentRow['callback_reference'] ?? '',
            $meta['callback_reference'] ?? '',
            $payload['callback_reference'] ?? '',
            $moduleReference['erp_request_no'] ?? '',
            $moduleReference['request_no'] ?? '',
            $paymentRow['source_ref_no'] ?? '',
        );

        $payloadJson = json_decode((string) ($paymentRow['payload_json'] ?? ''), true);
        if (is_array($payloadJson)) {
            $candidates[] = $payloadJson['identity']['erp_request_no'] ?? '';
            $candidates[] = $payloadJson['erp_request_no'] ?? '';
            $candidates[] = $payloadJson['callback']['callback_reference'] ?? '';
            $candidates[] = $payloadJson['source_payload']['identity']['erp_request_no'] ?? '';
            $candidates[] = $payloadJson['source_payload']['callback']['callback_reference'] ?? '';
            $candidates[] = $payloadJson['finance_request']['callback_reference'] ?? '';
        }

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '' && preg_match('/^ERP-REQ-/i', $candidate)) {
                return $candidate;
            }
        }

        // Fallback: if finance bridge captured the ERP request internally, lookup its request_no.
        $erpRequestId = (int) ($moduleReference['erp_request_id'] ?? 0);
        if ($erpRequestId > 0) {
            $found = $this->lookupUniversalRequestNoById($erpRequestId);
            if ($found !== '') {
                return $found;
            }
            $found = $this->lookupUniversalRequestNoByIdDirect($erpRequestId);
            if ($found !== '') {
                return $found;
            }
        }

        // Final fallback for HRMS rows: locate latest HRMS payroll request in ERP DB
        // by amount/source and not-yet-paid status. This fixes rows where Finance
        // stored only FIN-REQ-* in source_ref_no/callback_reference.
        $found = $this->lookupLatestHrmsPayrollRequestDirect($paymentRow);
        if ($found !== '') {
            return $found;
        }

        return '';
    }

    protected function lookupUniversalRequestNoById($erpRequestId)
    {
        $erpRequestId = (int) $erpRequestId;
        if ($erpRequestId <= 0) {
            return '';
        }
        $base = $this->erpUniversalBaseUrl();
        $url = $base . '/request.php?request_id=' . rawurlencode((string) $erpRequestId);
        $res = $this->getJsonFromErp($url);
        if (!empty($res['success']) && !empty($res['response']['data']['erp_request_no'])) {
            return (string) $res['response']['data']['erp_request_no'];
        }
        if (!empty($res['success']) && !empty($res['response']['data']['request_no'])) {
            return (string) $res['response']['data']['request_no'];
        }
        return '';
    }


    protected function lookupUniversalRequestNoByIdDirect($erpRequestId)
    {
        $erpRequestId = (int) $erpRequestId;
        if ($erpRequestId <= 0) {
            return '';
        }
        try {
            $erpDb = $this->erpDbName();
            $sql = 'SELECT request_no FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_requests` WHERE id = ? LIMIT 1';
            $row = $this->db->query($sql, array($erpRequestId))->getRowArray();
            if (!empty($row['request_no']) && preg_match('/^ERP-REQ-/i', (string) $row['request_no'])) {
                return (string) $row['request_no'];
            }
        } catch (\Throwable $e) {
        }
        return '';
    }

    protected function lookupLatestHrmsPayrollRequestDirect(array $paymentRow)
    {
        $sourceModule = strtolower(trim((string) ($paymentRow['source_module'] ?? '')));
        if ($sourceModule !== 'hrms') {
            return '';
        }
        try {
            $erpDb = $this->erpDbName();
            $amount = round((float) ($paymentRow['amount'] ?? 0), 2);
            $companyId = (int) ($paymentRow['company_id'] ?? 1);
            $sql = 'SELECT request_no FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_requests` '
                . 'WHERE source_module = ? AND target_module = ? AND request_type = ? '
                . 'AND request_no LIKE ? '
                . 'AND (payment_status IS NULL OR payment_status <> ?) '
                . 'AND (company_id = ? OR brand_id = ? OR ? = 0) '
                . 'AND (ABS(COALESCE(total_estimated_amount,0) - ?) < 0.01 OR COALESCE(total_estimated_amount,0) = 0) '
                . 'ORDER BY id DESC LIMIT 1';
            $row = $this->db->query($sql, array(
                'hrms', 'finance', 'payroll_payment', 'ERP-REQ-HRMS-PAY%', 'paid',
                $companyId, $companyId, $companyId, $amount
            ))->getRowArray();
            if (!empty($row['request_no'])) {
                return (string) $row['request_no'];
            }
        } catch (\Throwable $e) {
        }
        return '';
    }

    protected function erpDbName()
    {
        $name = trim((string) (getenv('ERP_DB_NAME') ?: 'erp_db'));
        return $name !== '' ? $name : 'erp_db';
    }

    protected function fetchUniversalErpRequest($erpRequestNo)
    {
        $url = $this->erpUniversalBaseUrl() . '/request.php?erp_request_no=' . rawurlencode((string) $erpRequestNo);
        $res = $this->getJsonFromErp($url);
        if (!empty($res['success']) && isset($res['response']) && is_array($res['response'])) {
            return $res['response'];
        }
        return array();
    }

    protected function resolveReceiptNo(array $paymentRow, array $payload)
    {
        $candidates = array(
            $paymentRow['receipt_no'] ?? '',
            $payload['receipt_no'] ?? '',
            $paymentRow['payment_receipt_no'] ?? '',
            $payload['payment_receipt_no'] ?? '',
        );
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }
        $paymentNo = trim((string) ($paymentRow['payment_request_no'] ?? ''));
        if ($paymentNo !== '') {
            return preg_replace('/^BP-/i', 'RCP-', $paymentNo);
        }
        return 'RCP-' . date('Ymd-His');
    }

    protected function erpUniversalBaseUrl()
    {
        $url = trim((string) (
            getenv('FINANCE_ERP_UNIVERSAL_BASE_URL')
            ?: getenv('ERP_UNIVERSAL_BASE_URL')
            ?: getenv('finance.erp.universalBaseUrl')
            ?: 'http://localhost/API/V1/erp'
        ));
        return rtrim($url, '/');
    }

    protected function erpUniversalApiKey()
    {
        return trim((string) (
            getenv('FINANCE_ERP_API_KEY')
            ?: getenv('ERP_API_KEY')
            ?: getenv('finance.erp.apiKey')
            ?: 'demo-erp-key'
        ));
    }

    protected function postJsonToErp($url, array $payload)
    {
        return $this->httpJsonToErp('POST', $url, $payload);
    }

    protected function getJsonFromErp($url)
    {
        return $this->httpJsonToErp('GET', $url, array());
    }

    protected function httpJsonToErp($method, $url, array $payload)
    {
        $headers = "Content-Type: application/json\r\nAccept: application/json\r\n";
        $headers .= 'X-ERP-API-Key: ' . $this->erpUniversalApiKey() . "\r\n";
        $headers .= "X-Module-Key: finance\r\n";
        $headers .= 'X-User-Id: ' . (string) (getenv('FINANCE_SYSTEM_USER_ID') ?: 177) . "\r\n";
        $headers .= "X-Brand-Id: 1\r\nX-Branch-Id: 1\r\n";

        $options = array(
            'method' => strtoupper((string) $method),
            'header' => $headers,
            'timeout' => 20,
            'ignore_errors' => true,
        );
        if (strtoupper((string) $method) !== 'GET') {
            $options['content'] = json_encode($payload, JSON_UNESCAPED_SLASHES);
        }

        $context = stream_context_create(array('http' => $options));
        $raw = @file_get_contents($url, false, $context);
        $httpStatus = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpStatus = (int) $m[1];
        }
        $decoded = json_decode((string) $raw, true);
        $success = $httpStatus >= 200 && $httpStatus < 300 && is_array($decoded) && !empty($decoded['success']);

        return array(
            'sent' => true,
            'skipped' => false,
            'success' => $success,
            'http_status' => $httpStatus,
            'url' => $url,
            'response' => is_array($decoded) ? $decoded : array('raw' => substr((string) $raw, 0, 1000)),
        );
    }

    /**
     * Only bank gateway integrations use direct HTTP. Module apps read erp_db.
     */
    protected function notifyBankGateway(array $paymentRow, array $payload, $eventName)
    {
        $gatewayUrl = trim((string) (getenv('FINANCE_BANK_GATEWAY_URL') ?: getenv('finance.bank.gateway.url') ?: ''));
        if ($gatewayUrl === '') {
            return array('sent' => false, 'skipped' => true, 'reason' => 'Bank gateway URL is not configured.');
        }

        return $this->postJson($gatewayUrl, $payload, 'bank_gateway');
    }

    public function resolveCallbackMeta(array $paymentRow)
    {
        $reference = trim((string) ($paymentRow['callback_reference'] ?? ''));
        $url = trim((string) ($paymentRow['callback_url'] ?? ''));
        $module = trim((string) ($paymentRow['source_module'] ?? ''));

        if ($url === '' || $reference === '') {
            $fromPayload = $this->extractFromPayloadJson((string) ($paymentRow['payload_json'] ?? ''));
            if ($url === '' && !empty($fromPayload['callback_url'])) {
                $url = (string) $fromPayload['callback_url'];
            }
            if ($reference === '' && !empty($fromPayload['callback_reference'])) {
                $reference = (string) $fromPayload['callback_reference'];
            }
            if ($module === '' && !empty($fromPayload['callback_module'])) {
                $module = (string) $fromPayload['callback_module'];
            }
        }

        if ($url === '' && $module !== '') {
            $url = $this->defaultCallbackUrlForModule($module);
        }

        if (($reference === '') && $module !== '' && !empty($paymentRow['source_ref_no'])) {
            $reference = $this->lookupCallbackReference($module, (int) ($paymentRow['company_id'] ?? 0), (string) $paymentRow['source_ref_no']);
        }

        return array(
            'callback_reference' => $reference,
            'callback_url' => $url,
            'callback_module' => $module !== '' ? $module : 'finance',
        );
    }

    protected function extractFromPayloadJson($json)
    {
        $data = json_decode((string) $json, true);
        if (!is_array($data)) {
            return array();
        }

        $candidates = array();
        if (!empty($data['callback']) && is_array($data['callback'])) {
            $candidates[] = $data['callback'];
        }
        if (!empty($data['source_payload']['callback']) && is_array($data['source_payload']['callback'])) {
            $candidates[] = $data['source_payload']['callback'];
        }
        if (!empty($data['posting_request']['payload_json'])) {
            $nested = json_decode((string) $data['posting_request']['payload_json'], true);
            if (is_array($nested)) {
                if (!empty($nested['callback']) && is_array($nested['callback'])) {
                    $candidates[] = $nested['callback'];
                }
                if (!empty($nested['payload']['callback']) && is_array($nested['payload']['callback'])) {
                    $candidates[] = $nested['payload']['callback'];
                }
            }
        }
        if (!empty($data['finance_request']) && is_array($data['finance_request'])) {
            $candidates[] = array(
                'callback_reference' => $data['finance_request']['reference_id'] ?? '',
            );
        }

        $out = array();
        foreach ($candidates as $callback) {
            if (!empty($callback['callback_url']) && empty($out['callback_url'])) {
                $out['callback_url'] = trim((string) $callback['callback_url']);
            }
            if (!empty($callback['callback_reference']) && empty($out['callback_reference'])) {
                $out['callback_reference'] = trim((string) $callback['callback_reference']);
            }
            if (!empty($callback['callback_module']) && empty($out['callback_module'])) {
                $out['callback_module'] = trim((string) $callback['callback_module']);
            }
        }

        return $out;
    }

    protected function lookupCallbackReference($module, $companyId, $sourceRef)
    {
        $module = strtolower(trim((string) $module));
        $companyId = (int) $companyId;
        $sourceRef = trim((string) $sourceRef);

        if ($module === 'hrms' && $this->db->tableExists('finance_hrms_payroll_payment_requests')) {
            $row = $this->db->table('finance_hrms_payroll_payment_requests')
                ->where('company_id', $companyId)
                ->groupStart()
                    ->where('request_no', $sourceRef)
                    ->orWhere('payroll_run_no', $sourceRef)
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            if ($row && !empty($row['callback_reference'])) {
                return (string) $row['callback_reference'];
            }
        }

        if ($this->db->tableExists('finance_module_inbound_requests')) {
            $row = $this->db->table('finance_module_inbound_requests')
                ->where('company_id', $companyId)
                ->where('source_module', $module)
                ->groupStart()
                    ->where('request_no', $sourceRef)
                    ->orWhere('document_no', $sourceRef)
                    ->orWhere('callback_reference', $sourceRef)
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            if ($row && !empty($row['callback_reference'])) {
                return (string) $row['callback_reference'];
            }
        }

        return $sourceRef;
    }

    protected function defaultCallbackUrlForModule($module)
    {
        $module = strtoupper(str_replace('-', '_', trim((string) $module)));
        $envKey = 'FINANCE_CALLBACK_' . $module . '_URL';
        $url = trim((string) (getenv($envKey) ?: getenv('finance.callback.' . strtolower($module) . '.url') ?: ''));
        return $url;
    }

    protected function postJson($url, array $payload, $sourceModule)
    {
        $headers = "Content-Type: application/json\r\nAccept: application/json\r\n";
        $apiKey = trim((string) (getenv('FINANCE_CALLBACK_TOKEN') ?: getenv('finance.callbackToken') ?: ''));
        if ($apiKey !== '') {
            $headers .= 'X-Finance-Api-Key: ' . $apiKey . "\r\n";
        }

        $context = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => $headers,
                'content' => json_encode($payload),
                'timeout' => 15,
                'ignore_errors' => true,
            ),
        ));

        $raw = @file_get_contents($url, false, $context);
        $httpStatus = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpStatus = (int) $m[1];
        }

        $decoded = json_decode((string) $raw, true);
        $success = $httpStatus >= 200 && $httpStatus < 300;

        return array(
            'sent' => true,
            'skipped' => false,
            'success' => $success,
            'http_status' => $httpStatus,
            'callback_url' => $url,
            'response' => is_array($decoded) ? $decoded : array('raw' => substr((string) $raw, 0, 1000)),
            'source_module' => $sourceModule,
        );
    }

    protected function persistCallbackResult($paymentId, array $result)
    {
        if ($paymentId <= 0 || !$this->db->tableExists('finance_bank_payment_requests')) {
            return;
        }

        $fields = $this->db->getFieldNames('finance_bank_payment_requests');
        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if (in_array('callback_status', $fields, true)) {
            if (!empty($result['skipped'])) {
                $update['callback_status'] = 'skipped';
            } elseif (!empty($result['success'])) {
                $update['callback_status'] = 'sent';
            } else {
                $update['callback_status'] = 'failed';
            }
        }
        if (in_array('callback_sent_at', $fields, true)) {
            $update['callback_sent_at'] = date('Y-m-d H:i:s');
        }
        if (in_array('callback_response_json', $fields, true)) {
            $update['callback_response_json'] = json_encode($result);
        }

        $this->db->table('finance_bank_payment_requests')->where('id', $paymentId)->update($update);
    }

    protected function logOutbound(array $paymentRow, array $payload, array $result, $eventName)
    {
        if (!$this->db->tableExists($this->logTable)) {
            return;
        }

        try {
            $this->db->table($this->logTable)->insert(array(
                'company_id' => (int) ($paymentRow['company_id'] ?? 1),
                'source_module' => (string) ($paymentRow['source_module'] ?? 'finance'),
                'endpoint' => 'bank-payment.callback.' . $eventName,
                'method' => 'POST',
                'request_ref' => (string) ($paymentRow['payment_request_no'] ?? ''),
                'idempotency_key' => null,
                'request_hash' => hash('sha256', json_encode($payload)),
                'status' => !empty($result['success']) ? 'accepted' : (!empty($result['skipped']) ? 'skipped' : 'failed'),
                'http_status' => (int) ($result['http_status'] ?? 0),
                'message' => !empty($result['skipped']) ? 'Callback skipped.' : 'Module callback dispatched.',
                'request_payload_json' => json_encode($payload),
                'response_payload_json' => json_encode($result),
                'ip_address' => '127.0.0.1',
                'user_agent' => 'FinanceBankPaymentCallbackService',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Best effort only.
        }
    }
}
