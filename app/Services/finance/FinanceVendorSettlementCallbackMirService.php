<?php

namespace App\Services\finance;

use App\Models\ERP\ERPModuleIntegrationModel;
use Config\ErpIntegration;

/**
 * Publishes additive Finance settlement MIR callbacks for other modules.
 *
 * New canonical events (aliases — existing consumers keep working):
 *   finance.refund.validated
 *   finance.refund.awaiting_bank_receipt
 *   finance.refund.received
 *   finance.refund.converted_to_credit
 *   finance.refund.no_cash_due
 *   finance.refund.settled
 *   finance.vendor_credit.created
 *   finance.vendor_credit.approved
 *   finance.vendor_credit.allocated
 *   finance.vendor_credit.exhausted
 *   finance.vendor_credit.reversed
 *   finance.purchase_return.financial_status_updated
 *
 * Always carries erp_request_id. Never opens procurement_db / inventory_db.
 * PHP 7.4 compatible.
 */
class FinanceVendorSettlementCallbackMirService
{
    /** @var ERPModuleIntegrationModel */
    protected $mir;

    public function __construct(?ERPModuleIntegrationModel $mir = null)
    {
        $this->mir = $mir ?: new ERPModuleIntegrationModel();
    }

    /**
     * @param string $requestKey e.g. finance.refund.received
     * @param array  $ctx        brand_id, company_id, erp_request_id, reference_type,
     *                           reference_id, refund_id, credit_id, financial_status, ...
     * @return array{queued:array,api_only:bool,request_key:string,erp_request_id:int}
     */
    public function publish(string $requestKey, array $ctx): array
    {
        $requestKey = trim($requestKey);
        if ($requestKey === '') {
            throw new \RuntimeException('Settlement MIR request_key is required.');
        }

        $brandId = (int) ($ctx['brand_id'] ?? $ctx['company_id'] ?? 0);
        $companyId = (int) ($ctx['company_id'] ?? $brandId);
        $erpRequestId = (int) ($ctx['erp_request_id'] ?? $ctx['request_id'] ?? 0);
        $referenceType = (string) ($ctx['reference_type'] ?? 'finance_vendor_refund');
        $referenceId = (int) ($ctx['reference_id'] ?? $ctx['refund_id'] ?? $ctx['credit_id'] ?? 0);
        $now = date('Y-m-d H:i:s');

        $statusPayload = $this->buildReadOnlyStatusPayload($ctx);

        $envelope = array(
            'schema_version' => '1.0',
            'company_id' => $companyId,
            'brand_id' => $brandId,
            'branch_id' => isset($ctx['branch_id']) ? (int) $ctx['branch_id'] : null,
            'source_module' => 'finance',
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'request_key' => $requestKey,
            'erp_request_id' => $erpRequestId,
            'original_erp_request_id' => $erpRequestId,
            'idempotency_key' => (string) ($ctx['idempotency_key'] ?? ($requestKey . ':' . $referenceId . ':' . ($erpRequestId > 0 ? $erpRequestId . ':' : '') . substr(md5(json_encode($statusPayload)), 0, 10))),
            'created_at' => $now,
            'payload' => $statusPayload,
        );

        $queued = array();
        $targets = isset($ctx['targets']) && is_array($ctx['targets']) ? $ctx['targets'] : array('procurement', 'inventory');
        foreach ($targets as $target) {
            $target = strtolower(trim((string) $target));
            if ($target === '' || $target === 'finance') {
                continue;
            }
            $row = $envelope;
            $row['target_module'] = $target;
            $queued[$target] = $this->mir->ensureQueued(array(
                'request_id' => $erpRequestId > 0 ? $erpRequestId : null,
                'brand_id' => $brandId,
                'branch_id' => $envelope['branch_id'],
                'source_module' => 'finance',
                'target_module' => $target,
                'request_key' => $requestKey,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'request_status' => 'pending',
                'payload' => $row,
                'created_by_user_id' => (int) ($ctx['user_id'] ?? 0),
            ));
        }

        // Always also emit the read-only financial_status_updated alias so other
        // modules can poll a single canonical key without knowing the action type.
        if ($requestKey !== 'finance.purchase_return.financial_status_updated') {
            $alias = $envelope;
            $alias['request_key'] = 'finance.purchase_return.financial_status_updated';
            $alias['idempotency_key'] = 'finance:prn_financial_status:' . $referenceId . ':' . ($statusPayload['financial_status'] ?? 'unknown') . ':' . ($erpRequestId > 0 ? $erpRequestId : '0');
            foreach ($targets as $target) {
                $target = strtolower(trim((string) $target));
                if ($target === '' || $target === 'finance') {
                    continue;
                }
                $row = $alias;
                $row['target_module'] = $target;
                $this->mir->ensureQueued(array(
                    'request_id' => $erpRequestId > 0 ? $erpRequestId : null,
                    'brand_id' => $brandId,
                    'branch_id' => $alias['branch_id'],
                    'source_module' => 'finance',
                    'target_module' => $target,
                    'request_key' => 'finance.purchase_return.financial_status_updated',
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'request_status' => 'pending',
                    'payload' => $row,
                    'created_by_user_id' => (int) ($ctx['user_id'] ?? 0),
                ));
            }
        }

        return array(
            'queued' => $queued,
            'api_only' => ErpIntegration::apiOnly(),
            'request_key' => $requestKey,
            'erp_request_id' => $erpRequestId,
            'financial_status' => (string) ($statusPayload['financial_status'] ?? ''),
        );
    }

    /**
     * Read-only settlement status payload for other modules.
     * Other modules must treat this as informational — they never write Finance books.
     */
    public function buildReadOnlyStatusPayload(array $ctx): array
    {
        return array(
            'financial_status' => (string) ($ctx['financial_status'] ?? $ctx['status'] ?? ''),
            'refund_id' => (int) ($ctx['refund_id'] ?? 0),
            'refund_no' => (string) ($ctx['refund_no'] ?? ''),
            'credit_id' => (int) ($ctx['credit_id'] ?? 0),
            'credit_no' => (string) ($ctx['credit_no'] ?? ''),
            'allocation_id' => (int) ($ctx['allocation_id'] ?? 0),
            'settlement_id' => (int) ($ctx['settlement_id'] ?? 0),
            'source_reference_type' => (string) ($ctx['source_reference_type'] ?? 'procurement_vendor_return'),
            'source_reference_id' => (int) ($ctx['source_reference_id'] ?? 0),
            'source_return_no' => (string) ($ctx['source_return_no'] ?? ''),
            'vendor_id' => (int) ($ctx['vendor_id'] ?? 0),
            'vendor_name' => (string) ($ctx['vendor_name'] ?? ''),
            'currency_code' => (string) ($ctx['currency_code'] ?? 'INR'),
            'calculated_total_amount' => round((float) ($ctx['calculated_total_amount'] ?? 0), 2),
            'cash_amount' => round((float) ($ctx['cash_amount'] ?? 0), 2),
            'credit_amount' => round((float) ($ctx['credit_amount'] ?? 0), 2),
            'refund_mode' => (string) ($ctx['refund_mode'] ?? ''),
            'receipt_voucher_no' => (string) ($ctx['receipt_voucher_no'] ?? ''),
            'recognition_voucher_no' => (string) ($ctx['recognition_voucher_no'] ?? ''),
            'bank_txn_ref' => (string) ($ctx['bank_txn_ref'] ?? ''),
            'reconciliation_status' => (string) ($ctx['reconciliation_status'] ?? ''),
            'erp_request_id' => (int) ($ctx['erp_request_id'] ?? 0),
            'updated_at' => (string) ($ctx['updated_at'] ?? date('Y-m-d H:i:s')),
            'read_only' => true,
        );
    }
}
