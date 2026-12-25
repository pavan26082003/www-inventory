<?php

namespace App\Services\Integration\Consumers;

use App\Services\Integration\IntegrationMessageConsumerInterface;
use App\Services\Integration\IntegrationPermanentException;
use Config\Database;
use Config\Procurement_Database;

/** Idempotent Finance payment/decision callback into Procurement invoices. */
class ProcurementPaymentMessageConsumer implements IntegrationMessageConsumerInterface
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Database::connect(Procurement_Database::GROUP, false);
    }

    public function inspect(array $message): array
    {
        $parsed = $this->parse($message);
        $builder = $this->db->table('proc_pm_vendor_invoices')->where('id', $parsed['invoice_id']);
        if ($parsed['brand_id'] > 0) {
            $builder->where('brand_id', $parsed['brand_id']);
        }
        $row = $builder->get(1)->getRowArray();
        if (empty($row)) {
            throw new IntegrationPermanentException('Procurement invoice was not found for Finance callback.');
        }

        return array_merge($parsed, array(
            'target_reference_type' => 'proc_pm_vendor_invoice',
            'target_reference_id' => (int) $row['id'],
            'target_reference_no' => (string) ($row['invoice_no'] ?? ''),
            'current_finance_payment_status' => (string) ($row['finance_payment_status'] ?? ''),
            'current_invoice_status' => (string) ($row['invoice_status'] ?? ''),
            'already_applied' => strtolower((string) ($row['finance_payment_status'] ?? '')) === $parsed['finance_payment_status']
                && strtolower((string) ($row['invoice_status'] ?? '')) === $parsed['invoice_status'],
        ));
    }

    public function consume(array $message): array
    {
        $inspection = $this->inspect($message);
        if (!empty($inspection['already_applied'])) {
            return array_merge($inspection, array('success' => true, 'duplicate' => true));
        }

        $update = array(
            'finance_payment_status' => $inspection['finance_payment_status'],
            'invoice_status' => $inspection['invoice_status'],
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($inspection['bank_reference_no'] !== '') {
            $update['payment_reference_no'] = $inspection['bank_reference_no'];
        }
        if ($inspection['finance_payment_status'] === 'paid') {
            $update['finance_paid_at'] = $inspection['paid_at'];
        }
        if ($inspection['paid_amount'] > 0) {
            $update['paid_amount'] = $inspection['paid_amount'];
        }

        $columns = $this->db->getFieldNames('proc_pm_vendor_invoices');
        $update = array_intersect_key($update, array_flip($columns));
        if (empty($update)) {
            throw new IntegrationPermanentException('Procurement invoice has no compatible payment callback columns.');
        }

        $builder = $this->db->table('proc_pm_vendor_invoices')->where('id', $inspection['invoice_id']);
        if ($inspection['brand_id'] > 0) {
            $builder->where('brand_id', $inspection['brand_id']);
        }
        if (!$builder->update($update)) {
            throw new \RuntimeException('Procurement invoice payment callback update failed.');
        }

        return array_merge($inspection, array('success' => true, 'duplicate' => false));
    }

    private function parse(array $message): array
    {
        $key = strtolower(trim((string) ($message['request_key'] ?? '')));
        if (strpos($key, 'finance.vendor_payment.') !== 0 && strpos($key, 'finance.vendor_invoice.') !== 0) {
            throw new IntegrationPermanentException('Unsupported Procurement payment callback event: ' . $key);
        }

        $envelope = json_decode((string) ($message['payload_json'] ?? ''), true);
        if (!is_array($envelope)) {
            throw new IntegrationPermanentException('Payment callback payload_json is not valid JSON.');
        }
        $payload = isset($envelope['payload']) && is_array($envelope['payload']) ? $envelope['payload'] : $envelope;
        $invoiceId = (int) ($payload['invoice_id'] ?? $envelope['reference_id'] ?? $message['reference_id'] ?? 0);
        if ($invoiceId <= 0) {
            throw new IntegrationPermanentException('Payment callback requires invoice_id.');
        }

        $rawStatus = strtolower(trim((string) ($payload['payment_status'] ?? $payload['finance_payment_status'] ?? $payload['decision'] ?? '')));
        if (strpos($key, 'finance.vendor_invoice.') === 0) {
            $decision = $rawStatus !== '' ? $rawStatus : strtolower(substr($key, strlen('finance.vendor_invoice.')));
            $financeStatus = $decision === 'rejected' ? 'rejected' : 'sent_to_finance';
        } else {
            if ($rawStatus === '') {
                $rawStatus = strtolower(substr($key, strlen('finance.vendor_payment.')));
            }
            $financeStatus = $rawStatus === 'failed' ? 'payment_failed'
                : ($rawStatus === 'rejected' ? 'rejected'
                : ($rawStatus === 'paid' ? 'paid' : 'sent_to_bank'));
        }

        $invoiceStatus = $financeStatus === 'paid' ? 'paid'
            : ($financeStatus === 'rejected' ? 'finance_rejected' : 'sent_to_finance');

        return array(
            'invoice_id' => $invoiceId,
            'brand_id' => (int) ($message['brand_id'] ?? $envelope['brand_id'] ?? 0),
            'finance_payment_status' => $financeStatus,
            'invoice_status' => $invoiceStatus,
            'bank_reference_no' => trim((string) ($payload['bank_reference_no'] ?? $payload['payment_reference_no'] ?? '')),
            'paid_at' => (string) ($payload['paid_at'] ?? date('Y-m-d H:i:s')),
            'paid_amount' => (float) ($payload['paid_amount'] ?? $payload['amount'] ?? 0),
            'erp_request_id' => (int) ($payload['erp_request_id'] ?? $payload['original_erp_request_id'] ?? $message['request_id'] ?? 0),
        );
    }
}
