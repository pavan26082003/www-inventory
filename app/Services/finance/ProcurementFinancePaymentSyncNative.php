<?php

namespace App\Services\finance;

use Config\ErpIntegration;

/**
 * @deprecated Legacy Finance→Procurement payment sync helpers.
 * Production path: FinanceVendorCallbackMirService MIR events.
 * lookupBankPaymentForInvoice only reads finance_db (still allowed).
 * Any procurement_db write path must stay gated by apiOnly.
 */
class ProcurementFinancePaymentSyncNative
{
    public static function lookupBankPaymentForInvoice($brandId, $invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        $brandId = (int) $brandId;
        if ($invoiceId <= 0 || $brandId <= 0) {
            return array();
        }

        try {
            $financeDb = \Config\Finance_Database::connect();
            if (!$financeDb || !@$financeDb->ping()) {
                return array();
            }

            $stmt = $financeDb->prepare("SELECT finance_request_id FROM finance_module_bridge_requests
                WHERE source_module = 'procurement'
                  AND reference_type = 'proc_pm_vendor_invoice'
                  AND reference_id = ?
                  AND (brand_id = ? OR company_id = ? OR brand_id IS NULL)
                ORDER BY id DESC LIMIT 1");
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('iii', $invoiceId, $brandId, $brandId);
            $stmt->execute();
            $bridge = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $financeRequestId = (int) ($bridge['finance_request_id'] ?? 0);
            if ($financeRequestId <= 0) {
                return array();
            }

            $requestCode = '';
            $rstmt = $financeDb->prepare('SELECT request_code FROM finance_requests WHERE id = ? LIMIT 1');
            if ($rstmt) {
                $rstmt->bind_param('i', $financeRequestId);
                $rstmt->execute();
                $reqRow = $rstmt->get_result()->fetch_assoc();
                $rstmt->close();
                $requestCode = trim((string) ($reqRow['request_code'] ?? ''));
            }

            $paymentRow = array();
            if ($requestCode !== '') {
                $pstmt = $financeDb->prepare("SELECT id, finance_request_id, payment_request_no, status, bank_reference_no, voucher_no, paid_at, sent_to_bank_at, amount
                    FROM finance_bank_payment_requests
                    WHERE source_ref_no = ?
                    ORDER BY id DESC LIMIT 1");
                if ($pstmt) {
                    $pstmt->bind_param('s', $requestCode);
                    $pstmt->execute();
                    $paymentRow = $pstmt->get_result()->fetch_assoc() ?: array();
                    $pstmt->close();
                }
            }

            if (empty($paymentRow)) {
                $colRes = $financeDb->query("SHOW COLUMNS FROM finance_bank_payment_requests LIKE 'finance_request_id'");
                if ($colRes && $colRes->num_rows > 0) {
                    $pstmt = $financeDb->prepare("SELECT id, finance_request_id, payment_request_no, status, bank_reference_no, voucher_no, paid_at, sent_to_bank_at, amount
                        FROM finance_bank_payment_requests
                        WHERE finance_request_id = ?
                        ORDER BY id DESC LIMIT 1");
                    if ($pstmt) {
                        $pstmt->bind_param('i', $financeRequestId);
                        $pstmt->execute();
                        $paymentRow = $pstmt->get_result()->fetch_assoc() ?: array();
                        $pstmt->close();
                    }
                }
            }

            return is_array($paymentRow) ? $paymentRow : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @deprecated Writes procurement_db. Unreachable when API-only is enabled.
     */
    public static function repairAwaitingBankInvoices($brandId, $userId = 0)
    {
        if (class_exists('\\Config\\ErpIntegration') && \Config\ErpIntegration::apiOnly()) {
            return array(
                'success' => false,
                'checked' => 0,
                'updated' => 0,
                'deprecated' => true,
                'api_only' => true,
                'integration_status' => 'integration_failed',
                'message' => 'Legacy procurement_db repair is disabled (ERP_INTEGRATION_API_ONLY).',
            );
        }

        $brandId = (int) $brandId;
        $userId = (int) $userId;
        $updated = 0;
        $checked = 0;

        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $res = $proc->query("SELECT id, finance_payment_status, payment_advice_status
                FROM proc_pm_vendor_invoices
                WHERE brand_id = {$brandId}
                  AND status != 'deleted'
                  AND finance_send_status = 'sent'
                  AND LOWER(finance_payment_status) IN ('pending_finance', 'approved_awaiting_bank', 'sent_to_bank')
                ORDER BY id ASC
                LIMIT 100");
            if (!$res) {
                return array('success' => false, 'checked' => 0, 'updated' => 0);
            }

            while ($row = $res->fetch_assoc()) {
                $checked++;
                $invoiceId = (int) ($row['id'] ?? 0);
                $bank = self::lookupBankPaymentForInvoice($brandId, $invoiceId);
                $bankStatus = strtolower(trim((string) ($bank['status'] ?? '')));
                if ($bankStatus !== 'paid') {
                    continue;
                }

                $hint = array(
                    'status' => 'paid',
                    'bank_reference_no' => (string) ($bank['bank_reference_no'] ?? ''),
                    'voucher_no' => (string) ($bank['voucher_no'] ?? ''),
                    'paid_at' => (string) ($bank['paid_at'] ?? date('Y-m-d H:i:s')),
                    'amount' => round((float) ($bank['amount'] ?? 0), 2),
                    'payment_request_no' => (string) ($bank['payment_request_no'] ?? ''),
                );

                $wb = ProcurementPaymentWritebackNative::applyInvoicePaymentStatus($invoiceId, $brandId, $hint);
                if (empty($wb['updated'])) {
                    continue;
                }

                $updated++;
                $adviceStatus = strtolower(trim((string) ($row['payment_advice_status'] ?? 'not_generated')));
                if (in_array($adviceStatus, array('', 'not_generated'), true)) {
                    try {
                        \App\Services\procurement\ProcurementPaymentAdviceService::afterFinancePaymentSuccess(
                            $invoiceId,
                            $brandId,
                            $hint,
                            $userId,
                            false
                        );
                    } catch (\Throwable $e) {
                    }
                }
            }
        } catch (\Throwable $e) {
            return array('success' => false, 'checked' => $checked, 'updated' => $updated, 'error' => $e->getMessage());
        }

        return array('success' => true, 'checked' => $checked, 'updated' => $updated);
    }
}
