<?php

namespace App\Services\finance;

use App\Models\ERP\ERPModuleIntegrationModel;
use Config\ErpIntegration;

/**
 * Publishes finance.vendor_payment.* / finance.vendor_invoice.* MIR callbacks
 * so Procurement/Inventory update without Finance opening their DBs.
 * Always carries erp_request_id (shared request identity).
 * PHP 7.4.33 compatible.
 */
class FinanceVendorCallbackMirService
{
    /** @var ERPModuleIntegrationModel */
    protected $mir;

    public function __construct(?ERPModuleIntegrationModel $mir = null)
    {
        $this->mir = $mir ?: new ERPModuleIntegrationModel();
    }

    /**
     * @return array{queued:array<int,int>,api_only:bool,erp_request_id:int}
     */
    public function publishPaymentStatus(array $ctx): array
    {
        $brandId = (int) ($ctx['brand_id'] ?? 0);
        $invoiceId = (int) ($ctx['invoice_id'] ?? $ctx['reference_id'] ?? 0);
        $erpRequestId = (int) ($ctx['erp_request_id'] ?? $ctx['request_id'] ?? $ctx['original_erp_request_id'] ?? 0);
        $status = strtolower(trim((string) ($ctx['payment_status'] ?? $ctx['status'] ?? 'paid')));
        $requestKey = 'finance.vendor_payment.' . ($status === 'paid' ? 'paid' : ($status === 'rejected' ? 'rejected' : 'updated'));
        $now = date('Y-m-d H:i:s');

        $innerPayload = array(
            'invoice_id' => $invoiceId,
            'invoice_no' => (string) ($ctx['invoice_no'] ?? ''),
            'po_id' => (int) ($ctx['po_id'] ?? 0),
            'po_no' => (string) ($ctx['po_no'] ?? ''),
            'erp_request_id' => $erpRequestId,
            'original_erp_request_id' => $erpRequestId,
            'payment_status' => $status,
            'finance_payment_status' => $status,
            'bank_reference_no' => (string) ($ctx['bank_reference_no'] ?? ''),
            'paid_amount' => (float) ($ctx['amount'] ?? $ctx['paid_amount'] ?? 0),
            'paid_at' => (string) ($ctx['paid_at'] ?? $now),
        );

        $payload = array(
            'schema_version' => '1.0',
            'company_id' => (int) ($ctx['company_id'] ?? $brandId),
            'brand_id' => $brandId,
            'branch_id' => isset($ctx['branch_id']) ? (int) $ctx['branch_id'] : null,
            'source_module' => 'finance',
            'reference_type' => 'proc_pm_vendor_invoice',
            'reference_id' => $invoiceId,
            'request_key' => $requestKey,
            'erp_request_id' => $erpRequestId,
            'original_erp_request_id' => $erpRequestId,
            'idempotency_key' => 'finance:vendor_payment:' . $invoiceId . ':' . $status . ':' . ($erpRequestId > 0 ? $erpRequestId . ':' : '') . date('YmdHis'),
            'created_at' => $now,
            'payload' => $innerPayload,
        );

        $queued = array();
        foreach (array('procurement', 'inventory') as $target) {
            $envelope = $payload;
            $envelope['target_module'] = $target;
            $queued[$target] = $this->mir->ensureQueued(array(
                'request_id' => $erpRequestId > 0 ? $erpRequestId : null,
                'brand_id' => $brandId,
                'branch_id' => $payload['branch_id'],
                'source_module' => 'finance',
                'target_module' => $target,
                'request_key' => $requestKey,
                'reference_type' => 'proc_pm_vendor_invoice',
                'reference_id' => $invoiceId,
                'request_status' => 'pending',
                'payload' => $envelope,
                'created_by_user_id' => (int) ($ctx['user_id'] ?? 0),
            ));
        }

        return array(
            'queued' => $queued,
            'api_only' => ErpIntegration::apiOnly(),
            'request_key' => $requestKey,
            'erp_request_id' => $erpRequestId,
        );
    }

    public function publishInvoiceDecision(array $ctx): array
    {
        $brandId = (int) ($ctx['brand_id'] ?? 0);
        $invoiceId = (int) ($ctx['invoice_id'] ?? 0);
        $erpRequestId = (int) ($ctx['erp_request_id'] ?? $ctx['request_id'] ?? $ctx['original_erp_request_id'] ?? 0);
        $decision = strtolower(trim((string) ($ctx['decision'] ?? 'approved')));
        $requestKey = 'finance.vendor_invoice.' . $decision;
        $now = date('Y-m-d H:i:s');

        $payload = array(
            'schema_version' => '1.0',
            'company_id' => (int) ($ctx['company_id'] ?? $brandId),
            'brand_id' => $brandId,
            'source_module' => 'finance',
            'target_module' => 'procurement',
            'reference_type' => 'proc_pm_vendor_invoice',
            'reference_id' => $invoiceId,
            'request_key' => $requestKey,
            'erp_request_id' => $erpRequestId,
            'original_erp_request_id' => $erpRequestId,
            'idempotency_key' => 'finance:vendor_invoice:' . $invoiceId . ':' . $decision . ':' . ($erpRequestId > 0 ? $erpRequestId . ':' : '') . date('YmdHis'),
            'created_at' => $now,
            'payload' => array(
                'invoice_id' => $invoiceId,
                'erp_request_id' => $erpRequestId,
                'original_erp_request_id' => $erpRequestId,
                'decision' => $decision,
                'match_status' => (string) ($ctx['match_status'] ?? ''),
                'note' => (string) ($ctx['note'] ?? ''),
            ),
        );

        $id = $this->mir->ensureQueued(array(
            'request_id' => $erpRequestId > 0 ? $erpRequestId : null,
            'brand_id' => $brandId,
            'source_module' => 'finance',
            'target_module' => 'procurement',
            'request_key' => $requestKey,
            'reference_type' => 'proc_pm_vendor_invoice',
            'reference_id' => $invoiceId,
            'request_status' => 'pending',
            'payload' => $payload,
            'created_by_user_id' => (int) ($ctx['user_id'] ?? 0),
        ));

        return array(
            'queued' => array('procurement' => $id),
            'request_key' => $requestKey,
            'erp_request_id' => $erpRequestId,
        );
    }
}
