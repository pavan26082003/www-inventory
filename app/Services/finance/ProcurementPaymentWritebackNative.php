<?php

namespace App\Services\finance;

use Config\ErpIntegration;

/**
 * @deprecated Legacy cross-database payment write-back into procurement_db.
 * Production path: FinanceVendorCallbackMirService (finance.vendor_payment.*).
 * Unreachable when ErpIntegration::apiOnly() is true. Safe to remove after cutover.
 */
class ProcurementPaymentWritebackNative
{
    /**
     * @deprecated Use FinanceVendorCallbackMirService::publishPaymentStatus() instead.
     */
    public static function applyInvoicePaymentStatus($invoiceId, $brandId, array $bankHint)
    {
        if (ErpIntegration::apiOnly()) {
            return array(
                'success' => false,
                'updated' => false,
                'deprecated' => true,
                'api_only' => true,
                'integration_status' => 'integration_failed',
                'error' => 'Legacy procurement_db payment write-back is disabled (ERP_INTEGRATION_API_ONLY). Use finance.vendor_payment.* MIR callbacks.',
            );
        }

        return self::legacyApplyInvoicePaymentStatus($invoiceId, $brandId, $bankHint);
    }

    /**
     * @deprecated Controlled rollback-testing path only.
     */
    protected static function legacyApplyInvoicePaymentStatus($invoiceId, $brandId, array $bankHint)
    {
        $invoiceId = (int) $invoiceId;
        $brandId = (int) $brandId;
        $status = strtolower(trim((string) ($bankHint['status'] ?? 'paid')));
        if ($invoiceId <= 0 || !in_array($status, array('paid', 'rejected', 'sent_to_bank', 'failed'), true)) {
            return array('success' => false, 'updated' => false, 'error' => 'Invalid invoice or status.');
        }

        $paymentStatus = $status === 'failed' ? 'payment_failed' : ($status === 'rejected' ? 'rejected' : ($status === 'paid' ? 'paid' : 'sent_to_bank'));
        $bankRef = (string) ($bankHint['bank_reference_no'] ?? ($bankHint['voucher_no'] ?? ''));
        $paidAt = (string) ($bankHint['paid_at'] ?? date('Y-m-d H:i:s'));
        $amount = round((float) ($bankHint['amount'] ?? 0), 2);

        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $erp = \Config\ERP_Database::connect();
        } catch (\Throwable $e) {
            return array('success' => false, 'updated' => false, 'error' => $e->getMessage());
        }

        $invRes = $proc->query("SELECT vi.id, vi.invoice_no, vi.invoice_type, vi.po_id, vi.total_amount, po.po_no, sr.erp_request_id
            FROM proc_pm_vendor_invoices vi
            LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
            LEFT JOIN proc_pm_sourcing_requests sr ON sr.id = po.sourcing_request_id
            WHERE vi.id = {$invoiceId} LIMIT 1");
        $invoice = ($invRes && ($row = $invRes->fetch_assoc())) ? $row : array();
        if (empty($invoice['id'])) {
            return array('success' => false, 'updated' => false, 'error' => 'Invoice not found.');
        }

        $invoiceStatus = $paymentStatus === 'paid' ? 'paid' : ($paymentStatus === 'rejected' ? 'finance_rejected' : 'sent_to_finance');
        $setParts = array(
            "finance_payment_status = '" . $proc->real_escape_string($paymentStatus) . "'",
            "invoice_status = '" . $proc->real_escape_string($invoiceStatus) . "'",
            "updated_at = NOW()",
        );
        $colRes = $proc->query("SHOW COLUMNS FROM proc_pm_vendor_invoices LIKE 'finance_paid_at'");
        if ($colRes && $colRes->num_rows > 0 && $paymentStatus === 'paid') {
            $setParts[] = "finance_paid_at = '" . $proc->real_escape_string($paidAt) . "'";
        }
        $colRes2 = $proc->query("SHOW COLUMNS FROM proc_pm_vendor_invoices LIKE 'payment_reference_no'");
        if ($colRes2 && $colRes2->num_rows > 0 && $bankRef !== '') {
            $setParts[] = "payment_reference_no = '" . $proc->real_escape_string($bankRef) . "'";
        }
        $colRes3 = $proc->query("SHOW COLUMNS FROM proc_pm_vendor_invoices LIKE 'paid_amount'");
        if ($colRes3 && $colRes3->num_rows > 0 && $amount > 0) {
            $setParts[] = 'paid_amount = ' . $amount;
        }
        $proc->query('UPDATE proc_pm_vendor_invoices SET ' . implode(', ', $setParts) . " WHERE id = {$invoiceId}");

        $responseJson = json_encode(array(
            'payment_status' => $paymentStatus,
            'finance_payment_status' => $paymentStatus,
            'bank_reference_no' => $bankRef,
            'payment_reference_no' => $bankRef,
            'paid_amount' => $amount,
            'paid_at' => $paidAt,
        ));

        $mirFinanceRow = self::fetchOne($erp, "SELECT id FROM erp_module_integration_requests
            WHERE source_module = 'procurement' AND target_module = 'finance'
              AND reference_type = 'proc_pm_vendor_invoice' AND reference_id = {$invoiceId}
            ORDER BY id DESC LIMIT 1");
        if (!empty($mirFinanceRow['id'])) {
            $erp->query("UPDATE erp_module_integration_requests SET request_status = 'completed',
                response_json = '" . $erp->real_escape_string($responseJson) . "',
                processed_at = NOW() WHERE id = " . (int) $mirFinanceRow['id']);
        }

        $mirInvRow = self::fetchOne($erp, "SELECT id FROM erp_module_integration_requests
            WHERE source_module = 'procurement' AND target_module = 'inventory'
              AND reference_type = 'proc_pm_vendor_invoice' AND reference_id = {$invoiceId}
            ORDER BY id DESC LIMIT 1");
        if (!empty($mirInvRow['id'])) {
            $erp->query("UPDATE erp_module_integration_requests SET request_status = '" . ($paymentStatus === 'paid' ? 'completed' : 'processing') . "',
                response_json = '" . $erp->real_escape_string($responseJson) . "',
                processed_at = NOW() WHERE id = " . (int) $mirInvRow['id']);
        }

        $erpRequestId = (int) ($invoice['erp_request_id'] ?? 0);
        if ($erpRequestId > 0) {
            $reqRow = self::fetchOne($erp, "SELECT response_payload_json FROM erp_requests WHERE id = {$erpRequestId} LIMIT 1");
            $existing = json_decode((string) ($reqRow['response_payload_json'] ?? ''), true);
            if (!is_array($existing)) {
                $existing = array();
            }
            $existing['invoice_payment'] = array(
                'invoice_id' => $invoiceId,
                'invoice_no' => (string) ($invoice['invoice_no'] ?? ''),
                'po_id' => (int) ($invoice['po_id'] ?? 0),
                'po_no' => (string) ($invoice['po_no'] ?? ''),
                'total_amount' => (float) ($invoice['total_amount'] ?? 0),
                'payment_status' => $paymentStatus,
                'finance_payment_status' => $paymentStatus,
                'bank_reference_no' => $bankRef,
                'payment_reference_no' => $bankRef,
                'paid_amount' => $amount,
                'paid_at' => $paidAt,
                'payment_date' => $paidAt,
            );
            $existing['procurement_vendor_invoice_payment_status'] = $paymentStatus;
            $fulfillment = $paymentStatus === 'paid' ? 'vendor_invoice_paid' : 'vendor_invoice_with_finance';
            $erp->query("UPDATE erp_requests SET response_payload_json = '" . $erp->real_escape_string(json_encode($existing)) . "',
                fulfillment_status = '" . $erp->real_escape_string($fulfillment) . "',
                updated_at = NOW() WHERE id = {$erpRequestId}");
        }

        if ($paymentStatus === 'paid') {
            try {
                \App\Services\procurement\ProcurementPaymentAdviceService::afterFinancePaymentSuccess(
                    $invoiceId,
                    $brandId > 0 ? $brandId : (int) ($invoice['brand_id'] ?? 1),
                    $bankHint,
                    0,
                    true
                );
            } catch (\Throwable $e) {
            }
        }

        return array(
            'success' => true,
            'updated' => true,
            'invoice_id' => $invoiceId,
            'status' => $paymentStatus,
        );
    }

    protected static function fetchOne($db, $sql)
    {
        $res = $db->query($sql);
        return ($res && ($row = $res->fetch_assoc())) ? $row : array();
    }
}
