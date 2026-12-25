<?php

namespace App\Services\procurement;

use App\Models\ERP\ERPModuleIntegrationModel;
use Config\ErpIntegration;
use Config\Database;
use Config\Procurement_Database;

/**
 * Applies finance.vendor_payment.* MIR into local proc_pm_vendor_invoices.
 * PHP 7.4.33 compatible.
 */
class ProcurementPaymentMirConsumerService
{
    /** @var ERPModuleIntegrationModel */
    protected $mir;

    public function __construct()
    {
        $this->mir = new ERPModuleIntegrationModel();
    }

    public function isPaymentEvent(string $requestKey): bool
    {
        $key = strtolower(trim($requestKey));
        return strpos($key, 'finance.vendor_payment.') === 0
            || strpos($key, 'finance.vendor_invoice.') === 0;
    }

    /**
     * @return array{processed:int,failed:int,skipped:int}
     */
    public function consumePending(int $brandId, int $limit = 50): array
    {
        if (!ErpIntegration::consumersEnabled()) {
            return array('processed' => 0, 'failed' => 0, 'skipped' => 0);
        }

        $brandId = (int) $brandId;
        $processed = 0;
        $failed = 0;
        $skipped = 0;

        $cfg = new Procurement_Database();
        $db = Database::connect($cfg->procurement, false);

        $rows = $this->mir->listPending('procurement', $brandId, $limit);
        foreach ($rows as $row) {
            $requestKey = (string) ($row['request_key'] ?? '');
            if (!$this->isPaymentEvent($requestKey)) {
                $skipped++;
                continue;
            }

            $id = (int) ($row['id'] ?? 0);
            try {
                $envelope = json_decode((string) ($row['payload_json'] ?? ''), true);
                if (!is_array($envelope)) {
                    $envelope = array();
                }
                $payload = isset($envelope['payload']) && is_array($envelope['payload']) ? $envelope['payload'] : $envelope;
                $invoiceId = (int) ($payload['invoice_id'] ?? $row['reference_id'] ?? 0);
                $erpRequestId = (int) ($payload['erp_request_id'] ?? $payload['original_erp_request_id'] ?? $envelope['erp_request_id'] ?? $row['request_id'] ?? 0);
                if ($invoiceId <= 0) {
                    throw new \RuntimeException('Missing invoice_id on payment callback.');
                }

                $status = strtolower(trim((string) ($payload['payment_status'] ?? $payload['finance_payment_status'] ?? $payload['decision'] ?? 'paid')));
                if (strpos(strtolower($requestKey), 'finance.vendor_invoice.') === 0) {
                    $decision = strtolower(trim((string) ($payload['decision'] ?? 'approved')));
                    $status = $decision === 'rejected' ? 'rejected' : 'sent_to_finance';
                }

                $paymentStatus = $status === 'failed' ? 'payment_failed' : ($status === 'rejected' ? 'rejected' : ($status === 'paid' ? 'paid' : 'sent_to_bank'));
                $invoiceStatus = $paymentStatus === 'paid' ? 'paid' : ($paymentStatus === 'rejected' ? 'finance_rejected' : 'sent_to_finance');
                $bankRef = (string) ($payload['bank_reference_no'] ?? $payload['payment_reference_no'] ?? '');
                $paidAt = (string) ($payload['paid_at'] ?? date('Y-m-d H:i:s'));
                $amount = (float) ($payload['paid_amount'] ?? $payload['amount'] ?? 0);

                $update = array(
                    'finance_payment_status' => $paymentStatus,
                    'invoice_status' => $invoiceStatus,
                    'updated_at' => date('Y-m-d H:i:s'),
                );
                if ($bankRef !== '') {
                    $update['payment_reference_no'] = $bankRef;
                }
                if ($paymentStatus === 'paid') {
                    $update['finance_paid_at'] = $paidAt;
                }
                if ($amount > 0) {
                    $update['paid_amount'] = $amount;
                }

                // Only update columns that exist.
                $cols = array();
                try {
                    $fieldRows = $db->query('SHOW COLUMNS FROM proc_pm_vendor_invoices')->getResultArray();
                    foreach ($fieldRows as $fr) {
                        $cols[] = (string) ($fr['Field'] ?? '');
                    }
                } catch (\Throwable $e) {
                }
                if (!empty($cols)) {
                    $filtered = array();
                    foreach ($update as $k => $v) {
                        if (in_array($k, $cols, true)) {
                            $filtered[$k] = $v;
                        }
                    }
                    $update = $filtered;
                }

                $db->table('proc_pm_vendor_invoices')->where('id', $invoiceId)->update($update);

                $this->mir->markProcessed($id, array(
                    'ok' => true,
                    'invoice_id' => $invoiceId,
                    'erp_request_id' => $erpRequestId,
                    'finance_payment_status' => $paymentStatus,
                ), 'completed');
                $processed++;
            } catch (\Throwable $e) {
                $this->mir->markFailed($id, $e->getMessage());
                $failed++;
                log_message('error', 'Procurement payment MIR consume failed id=' . $id . ': ' . $e->getMessage());
            }
        }

        return array('processed' => $processed, 'failed' => $failed, 'skipped' => $skipped);
    }
}
