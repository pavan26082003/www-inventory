<?php

namespace App\Services\finance;

use App\Models\ERP\ERPModuleIntegrationModel;
use Config\ErpIntegration;

/**
 * Named credit-note / refund MIR events for returns.
 * Equal-value replacements skip Finance (caller decides via skip_finance).
 * PHP 7.4.33 compatible.
 */
class FinanceCreditNoteMirService
{
    /** @var ERPModuleIntegrationModel */
    protected $mir;

    public function __construct(?ERPModuleIntegrationModel $mir = null)
    {
        $this->mir = $mir ?: new ERPModuleIntegrationModel();
    }

    /**
     * @param array $ctx Must include brand_id, return_id; optional: skip_finance, credit_amount, replacement_equal_value
     * @return array{queued:array,skipped:bool,reason?:string}
     */
    public function publishReturnSettlement(array $ctx): array
    {
        $skip = !empty($ctx['skip_finance']) || !empty($ctx['replacement_equal_value']);
        if ($skip) {
            return array(
                'queued' => array(),
                'skipped' => true,
                'reason' => 'Equal-value replacement: Finance credit note not required.',
                'api_only' => ErpIntegration::apiOnly(),
            );
        }

        $brandId = (int) ($ctx['brand_id'] ?? 0);
        $returnId = (int) ($ctx['return_id'] ?? $ctx['reference_id'] ?? 0);
        $event = strtolower(trim((string) ($ctx['event'] ?? 'credit_note_requested')));
        $requestKey = 'finance.vendor_return.' . $event;
        $now = date('Y-m-d H:i:s');

        $payload = array(
            'schema_version' => '1.0',
            'company_id' => (int) ($ctx['company_id'] ?? $brandId),
            'brand_id' => $brandId,
            'source_module' => (string) ($ctx['source_module'] ?? 'procurement'),
            'target_module' => 'finance',
            'reference_type' => (string) ($ctx['reference_type'] ?? 'proc_pm_purchase_return'),
            'reference_id' => $returnId,
            'request_key' => $requestKey,
            'idempotency_key' => 'finance:vendor_return:' . $returnId . ':' . $event . ':' . date('YmdHis'),
            'created_at' => $now,
            'payload' => array(
                'return_id' => $returnId,
                'return_no' => (string) ($ctx['return_no'] ?? ''),
                'po_id' => (int) ($ctx['po_id'] ?? 0),
                'invoice_id' => (int) ($ctx['invoice_id'] ?? 0),
                'credit_amount' => (float) ($ctx['credit_amount'] ?? 0),
                'refund_amount' => (float) ($ctx['refund_amount'] ?? 0),
                'event' => $event,
                'note' => (string) ($ctx['note'] ?? ''),
            ),
        );

        $id = $this->mir->ensureQueued(array(
            'brand_id' => $brandId,
            'source_module' => $payload['source_module'],
            'target_module' => 'finance',
            'request_key' => $requestKey,
            'reference_type' => $payload['reference_type'],
            'reference_id' => $returnId,
            'request_status' => 'pending',
            'payload' => $payload,
            'created_by_user_id' => (int) ($ctx['user_id'] ?? 0),
        ));

        return array(
            'queued' => array('finance' => $id),
            'skipped' => false,
            'request_key' => $requestKey,
            'api_only' => ErpIntegration::apiOnly(),
        );
    }
}
