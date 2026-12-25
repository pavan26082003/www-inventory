<?php

namespace App\Services\finance;

use Config\ErpIntegration;

/**
 * @deprecated Legacy cross-database write-back into procurement_db.
 *
 * Production path is API/MIR only via FinanceVendorSettlementCallbackMirService.
 * This helper is unreachable when ErpIntegration::apiOnly() is true (the default).
 * Safe to remove after cutover once Procurement consumes finance.refund.* /
 * finance.purchase_return.financial_status_updated MIR events.
 *
 * DO NOT call this as an automatic fallback on API failure.
 */
class FinanceVendorReturnSettlementNative
{
    /**
     * @deprecated Use FinanceVendorSettlementCallbackMirService::publish() instead.
     */
    public static function recordSettlement($procurementReturnId, $brandId, array $data)
    {
        if (ErpIntegration::apiOnly()) {
            return array(
                'success' => false,
                'message' => 'Legacy procurement_db write-back is disabled (ERP_INTEGRATION_API_ONLY). Publish finance.purchase_return.financial_status_updated via MIR instead.',
                'deprecated' => true,
                'api_only' => true,
                'integration_status' => 'integration_failed',
            );
        }

        return self::legacyRecordSettlement($procurementReturnId, $brandId, $data);
    }

    /**
     * @deprecated Controlled rollback-testing path only. Never call from production flows.
     */
    protected static function legacyRecordSettlement($procurementReturnId, $brandId, array $data)
    {
        $procurementReturnId = (int) $procurementReturnId;
        $brandId = (int) $brandId;
        if ($procurementReturnId <= 0) {
            return array('success' => false, 'message' => 'Procurement return id is required.');
        }

        $settlementType = strtolower(trim((string) ($data['settlement_type'] ?? 'refund')));
        $settlementStatus = strtolower(trim((string) ($data['settlement_status'] ?? 'settled')));
        $refundAmount = round((float) ($data['refund_amount'] ?? 0), 2);
        $creditAmount = round((float) ($data['credit_note_amount'] ?? 0), 2);
        $creditNoteNo = trim((string) ($data['credit_note_no'] ?? ''));
        $paymentRef = trim((string) ($data['payment_reference_no'] ?? ''));
        $settlementDate = trim((string) ($data['settlement_date'] ?? date('Y-m-d H:i:s')));

        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $erp = \Config\ERP_Database::connect();
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage(), 'integration_status' => 'integration_failed');
        }

        $retRes = $proc->query("SELECT * FROM proc_pm_purchase_returns WHERE id = {$procurementReturnId} LIMIT 1");
        $return = ($retRes && ($row = $retRes->fetch_assoc())) ? $row : array();
        if (empty($return['id'])) {
            return array('success' => false, 'message' => 'Procurement return not found.');
        }

        $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
        $financeStatus = in_array($settlementStatus, array('settled', 'refund_received', 'credit_note_received', 'adjusted_against_invoice'), true)
            ? $settlementStatus : 'finance_settlement_pending';

        $procUpdate = array(
            "financial_settlement_status = '" . $proc->real_escape_string($financeStatus) . "'",
            "finance_send_status = 'sent'",
            "updated_at = NOW()",
        );
        if (in_array($financeStatus, array('refund_received', 'credit_note_received', 'adjusted_against_invoice', 'settled'), true)) {
            $procUpdate[] = "prn_status = 'settled'";
        }
        $proc->query('UPDATE proc_pm_purchase_returns SET ' . implode(', ', $procUpdate) . " WHERE id = {$procurementReturnId}");

        $responseJson = json_encode(array(
            'settlement_type' => $settlementType,
            'settlement_status' => $settlementStatus,
            'financial_settlement_status' => $financeStatus,
            'refund_amount' => $refundAmount,
            'credit_note_amount' => $creditAmount,
            'credit_note_no' => $creditNoteNo,
            'payment_reference_no' => $paymentRef,
            'receive_to_account' => trim((string) ($data['receive_to_account'] ?? '')),
            'original_bank_payment_id' => (int) ($data['original_bank_payment_id'] ?? 0),
            'bank_receipt_id' => (int) ($data['bank_receipt_id'] ?? 0),
            'bank_book_entry_id' => (int) ($data['bank_book_entry_id'] ?? 0),
            'vendor_invoice_id' => (int) ($data['vendor_invoice_id'] ?? 0),
            'invoice_adjust' => isset($data['invoice_adjust']) && is_array($data['invoice_adjust']) ? $data['invoice_adjust'] : null,
            'settlement_date' => $settlementDate,
            'updated_at' => date('Y-m-d H:i:s'),
            'legacy_helper' => true,
        ));

        $mirFinance = self::fetchOne($erp, "SELECT id FROM erp_module_integration_requests
            WHERE source_module = 'procurement' AND target_module = 'finance'
              AND reference_type = 'procurement_vendor_return' AND reference_id = {$procurementReturnId}
            ORDER BY id DESC LIMIT 1");
        if (!empty($mirFinance['id'])) {
            $erp->query("UPDATE erp_module_integration_requests SET request_status = 'completed',
                response_json = '" . $erp->real_escape_string($responseJson) . "',
                processed_at = NOW() WHERE id = " . (int) $mirFinance['id']);
        }

        if ($erpRequestId > 0) {
            $reqRow = self::fetchOne($erp, "SELECT response_payload_json FROM erp_requests WHERE id = {$erpRequestId} LIMIT 1");
            $existing = json_decode((string) ($reqRow['response_payload_json'] ?? ''), true);
            if (!is_array($existing)) {
                $existing = array();
            }
            $existing['vendor_return_settlement'] = array(
                'settlement_type' => $settlementType,
                'settlement_status' => $settlementStatus,
                'financial_settlement_status' => $financeStatus,
                'refund_amount' => $refundAmount,
                'credit_note_amount' => $creditAmount,
                'credit_note_no' => $creditNoteNo,
                'payment_reference_no' => $paymentRef,
                'receive_to_account' => trim((string) ($data['receive_to_account'] ?? '')),
                'original_bank_payment_id' => (int) ($data['original_bank_payment_id'] ?? 0),
                'bank_receipt_id' => (int) ($data['bank_receipt_id'] ?? 0),
                'bank_book_entry_id' => (int) ($data['bank_book_entry_id'] ?? 0),
                'vendor_invoice_id' => (int) ($data['vendor_invoice_id'] ?? 0),
                'invoice_adjust' => isset($data['invoice_adjust']) && is_array($data['invoice_adjust']) ? $data['invoice_adjust'] : null,
                'settlement_date' => $settlementDate,
                'procurement_return_id' => $procurementReturnId,
            );
            $existing['procurement_return_settlement_status'] = $financeStatus;
            $fulfillment = ($return['return_status'] ?? '') === 'closed' ? 'closed' : 'vendor_return_settled';
            $erp->query("UPDATE erp_requests SET response_payload_json = '" . $erp->real_escape_string(json_encode($existing)) . "',
                fulfillment_status = '" . $erp->real_escape_string($fulfillment) . "',
                updated_at = NOW() WHERE id = {$erpRequestId}");
        }

        try {
            $finance = \Config\Finance_Database::connect();
            $finance->query("UPDATE finance_vendor_return_settlements SET settlement_status = '" . $finance->real_escape_string($settlementStatus) . "',
                settlement_date = '" . $finance->real_escape_string($settlementDate) . "',
                payment_reference_no = '" . $finance->real_escape_string($paymentRef) . "',
                credit_note_no = '" . $finance->real_escape_string($creditNoteNo) . "',
                finance_response_json = '" . $finance->real_escape_string($responseJson) . "',
                updated_at = NOW() WHERE procurement_return_id = {$procurementReturnId} ORDER BY id DESC LIMIT 1");
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'updated' => true,
            'deprecated' => true,
            'procurement_return_id' => $procurementReturnId,
            'settlement_status' => $settlementStatus,
            'financial_settlement_status' => $financeStatus,
        );
    }

    protected static function fetchOne($db, $sql)
    {
        $res = $db->query($sql);
        return ($res && ($row = $res->fetch_assoc())) ? $row : array();
    }
}
