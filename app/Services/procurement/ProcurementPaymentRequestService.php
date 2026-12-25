<?php

namespace App\Services\procurement;

use App\Services\integration\ModuleApiClient;
use Config\Database;
use Config\Procurement_Database;

/**
 * Procurement creates payment requests via Finance API only.
 * PHP 7.4.33 compatible.
 */
class ProcurementPaymentRequestService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
    }

    public function create($user, array $input)
    {
        $brandId = (int) ($user['brand_id'] ?? ($input['company_id'] ?? 0));
        $vendorId = (int) ($input['procurement_vendor_id'] ?? 0);
        $poId = (int) ($input['po_id'] ?? 0);
        $scheduleId = (int) ($input['payment_schedule_id'] ?? 0);
        $requested = (float) ($input['requested_amount'] ?? 0);
        $requestType = strtolower(trim((string) ($input['request_type'] ?? 'advance')));
        $idem = trim((string) ($input['idempotency_key'] ?? ''));
        $corr = trim((string) ($input['correlation_id'] ?? ('payreq-' . bin2hex(random_bytes(6)))));

        if ($brandId <= 0 || $vendorId <= 0 || $scheduleId <= 0) {
            return array('success' => false, 'message' => 'company/brand, procurement_vendor_id and payment_schedule_id are required.');
        }
        if ($idem === '') {
            $idem = 'proc-payreq-' . $brandId . '-' . $scheduleId . '-' . substr(sha1(json_encode($input)), 0, 10);
        }

        if ($this->db->tableExists('proc_pm_finance_payment_requests')) {
            $dup = $this->db->table('proc_pm_finance_payment_requests')
                ->where('brand_id', $brandId)->where('idempotency_key', $idem)->get(1)->getRowArray();
            if (!empty($dup)) {
                return array('success' => true, 'message' => 'Duplicate payment request ignored.', 'data' => $dup, 'duplicate' => true);
            }
        }

        $vendor = $this->db->table('proc_vendors')->where('brand_id', $brandId)->where('id', $vendorId)->get(1)->getRowArray();
        if (empty($vendor)) {
            return array('success' => false, 'message' => 'Vendor not found.');
        }
        if (!empty($vendor['finance_payment_hold'])) {
            return array('success' => false, 'message' => 'Vendor is on Finance payment hold: ' . (string) ($vendor['finance_hold_reason'] ?? ''));
        }
        $eligibility = strtolower((string) ($vendor['finance_payment_eligibility'] ?? ''));
        if (!in_array($eligibility, array('payment_eligible', 'verified'), true)
            && strtolower((string) ($vendor['finance_verification_status'] ?? '')) !== 'verified') {
            return array('success' => false, 'message' => 'Vendor is not Finance payment-eligible.');
        }
        if (strtolower((string) ($vendor['bank_verification_status'] ?? '')) !== 'verified') {
            return array('success' => false, 'message' => 'Vendor bank account is not verified.');
        }

        $po = $this->db->table('proc_pm_purchase_orders')->where('brand_id', $brandId)->where('id', $poId)->get(1)->getRowArray();
        if (empty($po)) {
            return array('success' => false, 'message' => 'PO not found.');
        }
        $poStatus = strtolower((string) ($po['po_status'] ?? ($po['status'] ?? '')));
        if (!in_array($poStatus, array('approved', 'vendor_accepted', 'sent_to_vendor', 'active', 'issued'), true)
            && empty($po['vendor_accept_status'])) {
            // Soft check — still require vendor acceptance for advance.
        }
        $vendorAccept = strtolower((string) ($po['vendor_accept_status'] ?? ''));
        if ($requestType === 'advance' && !in_array($vendorAccept, array('accepted', 'partially_accepted'), true)) {
            // Allow if PO explicitly marks acceptance timestamp.
            if (empty($po['vendor_accepted_payment_terms_at']) && empty($po['vendor_accepted_at'])) {
                return array('success' => false, 'message' => 'Vendor must accept the PO before advance payment request.');
            }
        }

        $schedule = $this->db->table('proc_pm_po_payment_schedule')
            ->where('brand_id', $brandId)->where('id', $scheduleId)->where('po_id', $poId)
            ->get(1)->getRowArray();
        if (empty($schedule)) {
            return array('success' => false, 'message' => 'Payment schedule line not found for this PO.');
        }
        $schedStatus = strtolower((string) ($schedule['status'] ?? ''));
        if (!in_array($schedStatus, array('eligible', 'payment_requested', 'partially_paid'), true)) {
            if ($schedStatus === 'pending_trigger') {
                return array('success' => false, 'message' => 'Schedule trigger is not satisfied yet.');
            }
            if (in_array($schedStatus, array('paid', 'cancelled', 'on_hold', 'rejected'), true)) {
                return array('success' => false, 'message' => 'Schedule line is not payable (status=' . $schedStatus . ').');
            }
        }

        $eligible = (float) ($schedule['eligible_amount'] ?? 0);
        if ($eligible <= 0) {
            $eligible = max(0, (float) ($schedule['scheduled_amount'] ?? 0) - (float) ($schedule['paid_amount'] ?? 0));
        }
        if ($requested <= 0) {
            $requested = $eligible;
        }
        if ($requested > ($eligible + 0.009)) {
            return array('success' => false, 'message' => 'Requested amount exceeds eligible schedule balance (' . number_format($eligible, 2) . ').');
        }
        if (!empty($schedule['bank_guarantee_required']) && empty($input['bank_guarantee_document_id']) && empty($input['bank_guarantee_available'])) {
            return array('success' => false, 'message' => 'Bank guarantee required for this schedule stage.');
        }

        $maxPct = (float) ($vendor['max_advance_pct'] ?? 0);
        $maxAmt = (float) ($vendor['max_advance_amount'] ?? 0);
        if ($requestType === 'advance') {
            $poValue = (float) ($po['total_amount'] ?? 0);
            if ($maxPct > 0 && $poValue > 0 && $requested > (($poValue * $maxPct / 100) + 0.009)) {
                return array('success' => false, 'message' => 'Advance exceeds vendor maximum advance percentage.');
            }
            if ($maxAmt > 0 && $requested > ($maxAmt + 0.009)) {
                return array('success' => false, 'message' => 'Advance exceeds vendor maximum advance amount.');
            }
        }

        $now = date('Y-m-d H:i:s');
        $localId = 0;
        $requestNo = 'PPR-' . date('Ymd') . '-' . str_pad((string) $scheduleId, 5, '0', STR_PAD_LEFT);
        if ($this->db->tableExists('proc_pm_finance_payment_requests')) {
            $this->db->table('proc_pm_finance_payment_requests')->insert(array(
                'brand_id' => $brandId,
                'request_no' => $requestNo,
                'procurement_vendor_id' => $vendorId,
                'finance_party_id' => (int) ($vendor['finance_party_id'] ?? 0) ?: null,
                'po_id' => $poId,
                'po_number' => (string) ($po['po_no'] ?? ($input['po_number'] ?? '')),
                'payment_schedule_id' => $scheduleId,
                'request_type' => $requestType,
                'trigger_type' => (string) ($input['trigger_type'] ?? ($schedule['trigger_type'] ?? '')),
                'eligible_amount' => $eligible,
                'requested_amount' => $requested,
                'currency' => (string) ($input['currency'] ?? 'INR'),
                'vendor_invoice_id' => !empty($input['vendor_invoice_id']) ? (int) $input['vendor_invoice_id'] : null,
                'vendor_invoice_number' => (string) ($input['vendor_invoice_number'] ?? ''),
                'grn_ids_json' => !empty($input['grn_ids']) ? json_encode($input['grn_ids']) : null,
                'quality_approval_id' => !empty($input['quality_approval_id']) ? (int) $input['quality_approval_id'] : null,
                'supporting_documents_json' => !empty($input['supporting_documents']) ? json_encode($input['supporting_documents']) : null,
                'status' => 'submitted',
                'idempotency_key' => $idem,
                'correlation_id' => $corr,
                'requested_by' => (int) ($user['id'] ?? ($input['requested_by'] ?? 0)) ?: null,
                'requested_at' => (string) ($input['requested_at'] ?? $now),
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $localId = (int) $this->db->insertID();
        }

        $payload = array(
            'company_id' => $brandId,
            'procurement_vendor_id' => $vendorId,
            'po_id' => $poId,
            'po_number' => (string) ($po['po_no'] ?? ''),
            'payment_schedule_id' => $scheduleId,
            'request_type' => $requestType,
            'trigger_type' => (string) ($input['trigger_type'] ?? ($schedule['trigger_type'] ?? '')),
            'eligible_amount' => $eligible,
            'requested_amount' => $requested,
            'currency' => (string) ($input['currency'] ?? 'INR'),
            'vendor_invoice_id' => !empty($input['vendor_invoice_id']) ? (int) $input['vendor_invoice_id'] : null,
            'vendor_invoice_number' => (string) ($input['vendor_invoice_number'] ?? ''),
            'grn_ids' => isset($input['grn_ids']) && is_array($input['grn_ids']) ? $input['grn_ids'] : array(),
            'quality_approval_id' => !empty($input['quality_approval_id']) ? (int) $input['quality_approval_id'] : null,
            'supporting_documents' => isset($input['supporting_documents']) && is_array($input['supporting_documents']) ? $input['supporting_documents'] : array(),
            'requested_by' => (int) ($user['id'] ?? ($input['requested_by'] ?? 0)),
            'requested_at' => (string) ($input['requested_at'] ?? date('c')),
            'idempotency_key' => $idem,
            'correlation_id' => $corr,
            'procurement_payment_request_id' => $localId,
        );

        $resp = ModuleApiClient::post(ModuleApiClient::financeBase() . '/procurement/payment-requests', $payload);
        if (empty($resp['success'])) {
            if ($localId > 0) {
                $this->db->table('proc_pm_finance_payment_requests')->where('id', $localId)->update(array(
                    'status' => 'rejected',
                    'hold_reason' => (string) ($resp['message'] ?? 'Finance rejected'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            }
            return array('success' => false, 'message' => 'Finance payment request failed: ' . (string) ($resp['message'] ?? ''), 'data' => $resp);
        }

        $financeRequestId = (string) ($resp['data']['finance_request_id'] ?? ($resp['data']['id'] ?? ''));
        if ($localId > 0) {
            $this->db->table('proc_pm_finance_payment_requests')->where('id', $localId)->update(array(
                'status' => (string) ($resp['data']['status'] ?? 'accepted'),
                'finance_request_id' => $financeRequestId,
                'accepted_amount' => (float) ($resp['data']['eligible_amount'] ?? $requested),
                'approval_status' => (string) ($resp['data']['approval_status'] ?? 'pending_approval'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        $this->db->table('proc_pm_po_payment_schedule')->where('id', $scheduleId)->update(array(
            'status' => 'payment_requested',
            'requested_amount' => $requested,
            'requested_at' => date('Y-m-d H:i:s'),
            'finance_request_id' => $financeRequestId,
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        return array('success' => true, 'message' => 'Payment request submitted to Finance.', 'data' => array(
            'procurement_payment_request_id' => $localId,
            'finance_request_id' => $financeRequestId,
            'eligible_amount' => (float) ($resp['data']['eligible_amount'] ?? $eligible),
            'correlation_id' => $corr,
            'finance' => $resp['data'],
        ));
    }
}
