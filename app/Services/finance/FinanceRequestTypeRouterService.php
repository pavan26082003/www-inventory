<?php

namespace App\Services\finance;

/**
 * Finance-side classifier for inbound erp_requests / MIR.
 * Does NOT change Inventory or Procurement workflows — only decides how Finance handles a row.
 * PHP 7.4.33 compatible.
 */
class FinanceRequestTypeRouterService
{
    public const WORKFLOW_APPROVE_ONLY = 'approve_only';
    public const WORKFLOW_PAY = 'pay';
    public const WORKFLOW_MATCH_PAY = 'match_pay';
    public const WORKFLOW_POST_ONLY = 'post_only';
    public const WORKFLOW_CREDIT_REFUND = 'credit_refund';
    public const WORKFLOW_MAPPING_ONLY = 'mapping_only';
    public const WORKFLOW_OBSERVE = 'observe';
    public const WORKFLOW_SKIP_INBOX = 'skip_inbox';

    /**
     * Classify an inbound bridge/payload into a Finance workflow.
     *
     * @return array{
     *   workflow:string,
     *   create_finance_request:bool,
     *   payment_required:bool,
     *   bank_required:bool,
     *   run_three_way_match:bool,
     *   skip_grn_check:bool,
     *   label:string,
     *   request_type:string,
     *   erp_request_id:int,
     *   reason:string
     * }
     */
    public function classify(array $bridge, array $payload): array
    {
        $requestType = strtolower(trim((string) ($payload['request_type'] ?? ($bridge['request_type'] ?? ''))));
        $requestKey = strtolower(trim((string) ($bridge['request_key'] ?? ($payload['request_key'] ?? ''))));
        $referenceType = strtolower(trim((string) ($bridge['reference_type'] ?? ($payload['reference_type'] ?? ''))));
        $sourceModule = strtolower(trim((string) ($bridge['source_module'] ?? ($payload['source_module'] ?? ''))));
        $invoiceType = strtolower(trim((string) ($payload['invoice_type'] ?? '')));
        $erpRequestId = (int) ($bridge['request_id'] ?? ($payload['original_erp_request_id'] ?? ($payload['erp_request_id'] ?? 0)));

        // Item identity sync → Finance reference cache (Option A; not Requests inbox).
        if (strpos($requestKey, 'inventory.item.') === 0 || $referenceType === 'inventory_item') {
            return $this->result(self::WORKFLOW_MAPPING_ONLY, false, false, false, false, true, 'Item reference sync', $requestType, $erpRequestId, 'Option A: identity/HSN/UOM cache only; vouchers use default ledgers.');
        }

        // Vendor return SETTLEMENT (refund / credit note) must reach Finance even though
        // the parent erp_request type is the logistics-only 'purchase_return_request'.
        if (
            $referenceType === 'procurement_vendor_return'
            || strpos($requestKey, 'procurement.vendor_return.') === 0
            || $requestType === 'procurement_vendor_return_settlement'
            || isset($payload['settlement_type'])
        ) {
            // Inbound money (vendor pays us) — never route to the outgoing bank-payment queue.
            return $this->result(self::WORKFLOW_CREDIT_REFUND, true, false, false, false, true, 'Vendor return settlement', 'procurement_vendor_return_settlement', $erpRequestId, 'Refund / credit note from vendor return — settle on Vendor Return Settlements page.');
        }

        // Logistics / handoff events that must not open a Finance payment inbox.
        if ($this->isLogisticsOnly($requestType, $requestKey)) {
            return $this->result(self::WORKFLOW_SKIP_INBOX, false, false, false, false, true, 'Logistics (non-finance)', $requestType, $erpRequestId, 'Not a Finance money/approval request.');
        }

        // AMS paid lifecycle evidence (repair / maintenance / renewal) — approve the
        // expense evidence; receipt PDF is attached. Not a bank-payment request.
        $amsLifecycleEvidence = (
            in_array($requestType, array(
                'repair_finance_approval',
                'maintenance_finance_approval',
                'digital_renewal_finance_approval',
                'asset_disposal_finance_handoff',
            ), true)
            || strpos($requestType, 'repair_finance') !== false
            || strpos($requestType, 'maintenance_finance') !== false
            || strpos($requestType, 'renewal_finance') !== false
            || (
                in_array($sourceModule, array('asset_management', 'assets'), true)
                && (
                    strpos($requestKey, 'asset_management.lifecycle_finance_approval') === 0
                    || !empty($payload['ams_finance_handoff'])
                    || !empty($payload['payment_receipt_path'])
                    || !empty($payload['payment_receipt_base64'])
                    || !empty($payload['has_payment_receipt'])
                    || in_array(strtolower((string) ($payload['source'] ?? '')), array('repair', 'maintenance', 'digital_renewal', 'disposal'), true)
                )
            )
        );
        if ($amsLifecycleEvidence) {
            $label = 'AMS payment evidence review';
            $src = strtolower((string) ($payload['source'] ?? ''));
            if (strpos($requestType, 'repair') !== false || $src === 'repair') {
                $label = 'Repair payment evidence review';
            } elseif (strpos($requestType, 'renewal') !== false || $src === 'digital_renewal') {
                $label = 'Renewal payment evidence review';
            } elseif (strpos($requestType, 'maintenance') !== false || $src === 'maintenance') {
                $label = 'Maintenance payment evidence review';
            } elseif (strpos($requestType, 'disposal') !== false || $src === 'disposal') {
                $label = 'Disposal finance evidence review';
            }
            return $this->result(
                self::WORKFLOW_APPROVE_ONLY,
                true,
                false,
                false,
                false,
                false,
                $label,
                $requestType !== '' ? $requestType : 'repair_finance_approval',
                $erpRequestId,
                'Review the uploaded receipt / evidence, then approve or reject.'
            );
        }

        // Purchase spend approval (Procurement or Asset Management quote/purchase gates).
        if (
            $requestType === 'procurement_finance_approval'
            || $requestType === 'digital_finance_approval'
            || $requestType === 'asset_disposal_approval'
            || $requestType === 'asset_finance_approval'
            || $requestType === 'lifecycle_finance_approval'
            || $requestType === 'incident_finance_approval'
            || $requestType === 'disposal_finance_approval'
            || strpos($requestKey, 'procurement.finance_approval') === 0
            || strpos($requestKey, 'finance.purchase_approval') === 0
            || strpos($requestKey, 'asset_management.procurement_finance_approval') === 0
            || strpos($requestKey, 'asset_management.digital_finance_approval') === 0
            || strpos($requestKey, 'asset_management.disposal_finance_approval') === 0
            || strpos($requestKey, 'asset_management.lifecycle_finance_approval') === 0
            || strpos($requestKey, 'asset_management.incident_finance_approval') === 0
        ) {
            $label = 'Purchase finance approval';
            if ($requestType === 'digital_finance_approval' || strpos($requestKey, 'digital_finance') !== false) {
                $label = 'Digital asset purchase approval';
            } elseif (strpos($requestType, 'disposal') !== false || strpos($requestKey, 'disposal') !== false) {
                $label = 'Asset disposal finance approval';
            } elseif ($sourceModule === 'asset_management' || $sourceModule === 'assets') {
                $label = 'Asset Management finance approval';
            }
            return $this->result(
                self::WORKFLOW_APPROVE_ONLY,
                true,
                false,
                false,
                false,
                false,
                $label,
                $requestType !== '' ? $requestType : 'procurement_finance_approval',
                $erpRequestId,
                'Approve/reject only.'
            );
        }

        // Asset Management refund / credit settlement.
        if (
            $requestType === 'procurement_refund'
            || strpos($requestKey, 'asset_management.procurement_refund') === 0
        ) {
            return $this->result(
                self::WORKFLOW_CREDIT_REFUND,
                true,
                false,
                false,
                false,
                true,
                'Asset Management refund settlement',
                $requestType !== '' ? $requestType : 'procurement_refund',
                $erpRequestId,
                'Refund / credit settlement from Asset Management procurement return.'
            );
        }

        // Advance payment / advance invoice.
        if (
            $requestType === 'procurement_advance_payment_request'
            || strpos($requestKey, 'advance_payment') !== false
            || strpos($requestKey, 'advance_invoice') !== false
            || $invoiceType === 'advance'
        ) {
            return $this->result(self::WORKFLOW_PAY, true, true, true, false, true, 'Advance payment', $requestType !== '' ? $requestType : 'procurement_advance_payment_request', $erpRequestId, 'Pay without GRN match.');
        }

        // Vendor invoice / vendor payment (final/partial/balance).
        if (
            in_array($requestType, array('vendor_invoice_request', 'vendor_payment_request', 'vendor_invoice', 'procurement_vendor_invoice'), true)
            || $referenceType === 'proc_pm_vendor_invoice'
            || strpos($requestKey, 'vendor_invoice') !== false
            || strpos($requestKey, 'vendor_payment') !== false
        ) {
            $skipGrn = in_array($invoiceType, array('advance', 'down_payment'), true);
            return $this->result(
                $skipGrn ? self::WORKFLOW_PAY : self::WORKFLOW_MATCH_PAY,
                true,
                true,
                true,
                !$skipGrn,
                $skipGrn,
                'Vendor invoice / payment',
                $requestType !== '' ? $requestType : 'vendor_invoice_request',
                $erpRequestId,
                $skipGrn ? 'Advance-style invoice.' : 'Three-way match then pay.'
            );
        }

        // Returns / credit / refund.
        if (
            strpos($requestType, 'return') !== false
            || strpos($requestType, 'credit') !== false
            || strpos($requestType, 'refund') !== false
            || strpos($requestKey, 'vendor_return') !== false
            || strpos($requestKey, 'credit_note') !== false
            || strpos($requestKey, 'refund') !== false
        ) {
            if (!empty($payload['skip_finance']) || !empty($payload['replacement_equal_value'])) {
                return $this->result(self::WORKFLOW_SKIP_INBOX, false, false, false, false, true, 'Equal-value replacement', $requestType, $erpRequestId, 'No money impact — skip Finance.');
            }
            return $this->result(self::WORKFLOW_CREDIT_REFUND, true, true, true, false, true, 'Credit note / refund', $requestType !== '' ? $requestType : 'vendor_return_credit', $erpRequestId, 'Credit/refund workflow.');
        }

        // Inventory GRN / stock valuation posting (optional).
        if (
            in_array($requestType, array('inventory_grn', 'stock_received', 'stock_adjustment_request', 'inventory_adjustment'), true)
            || strpos($requestKey, 'inventory.grn') === 0
            || strpos($requestKey, 'stock_received') !== false
        ) {
            return $this->result(self::WORKFLOW_POST_ONLY, true, false, false, false, true, 'Inventory posting', $requestType !== '' ? $requestType : 'inventory_grn', $erpRequestId, 'Accounting post only.');
        }

        // Payroll / assets / Asset Management / tax / expense — keep existing payment classification.
        if (in_array($requestType, array(
                'payroll_payment',
                'payroll_payment_request',
                'asset_purchase_request',
                'asset_payment_request',
                'lifecycle_payment_request',
                'repair_payment_request',
                'renewal_payment_request',
                'tax_payment',
                'tax_payment_due',
                'expense',
            ), true)
            || in_array($sourceModule, array('hrms', 'payroll', 'ems', 'assets', 'asset_management'), true)
        ) {
            $pay = !in_array($requestType, array('asset_capitalization', 'asset_depreciation'), true);
            $labelSource = $sourceModule;
            if ($labelSource === 'asset_management' || $labelSource === 'assets') {
                $labelSource = 'Asset Management';
            }
            return $this->result(
                $pay ? self::WORKFLOW_PAY : self::WORKFLOW_POST_ONLY,
                true,
                $pay,
                $pay,
                false,
                true,
                ucfirst($labelSource !== '' ? $labelSource : 'module') . ' request',
                $requestType !== '' ? $requestType : 'general',
                $erpRequestId,
                'Module payment/posting request.'
            );
        }

        // Unknown but targeted to Finance: still create inbox so nothing is lost.
        if ($requestType === '' && $requestKey === '') {
            return $this->result(self::WORKFLOW_OBSERVE, true, false, false, false, true, 'General finance request', 'general', $erpRequestId, 'Unclassified — parked in Finance inbox.');
        }

        return $this->result(self::WORKFLOW_OBSERVE, true, false, false, false, true, 'General finance request', $requestType !== '' ? $requestType : 'general', $erpRequestId, 'Default observe/inbox.');
    }

    protected function isLogisticsOnly(string $requestType, string $requestKey): bool
    {
        $keys = array(
            'inventory.purchase_request.procurement_requested',
            'inventory.purchase_return_request.procurement_requested',
            'procurement.purchase_order.vendor_accepted',
            'procurement.po.generated',
            'procurement.prn.sent_to_inventory',
            'procurement.prn.replacement_inbound',
        );
        if (in_array($requestKey, $keys, true)) {
            return true;
        }

        $types = array(
            'purchase_request',
            'reorder_purchase_request',
            'material_request',
            'stock_request',
            'purchase_return_request',
            'procurement_purchase_order_inventory_intake',
            'procurement_prn_replacement_inbound',
            'purchase_return_note',
            'purchase_return_note_update',
        );
        return in_array($requestType, $types, true);
    }

    /**
     * @return array<string,mixed>
     */
    protected function result(
        string $workflow,
        bool $create,
        bool $payment,
        bool $bank,
        bool $match,
        bool $skipGrn,
        string $label,
        string $requestType,
        int $erpRequestId,
        string $reason
    ): array {
        return array(
            'workflow' => $workflow,
            'create_finance_request' => $create,
            'payment_required' => $payment,
            'bank_required' => $bank,
            'run_three_way_match' => $match,
            'skip_grn_check' => $skipGrn,
            'label' => $label,
            'request_type' => $requestType,
            'erp_request_id' => $erpRequestId,
            'reason' => $reason,
        );
    }
}
