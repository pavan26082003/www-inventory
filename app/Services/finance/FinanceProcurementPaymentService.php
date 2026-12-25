<?php

namespace App\Services\finance;

use App\Services\integration\ModuleApiClient;
use Config\Finance_Database;

/**
 * Finance receives Procurement payment requests and runs bill-wise payment batches
 * with maker-checker (no direct_post in normal flow).
 * PHP 7.4.33 compatible.
 */
class FinanceProcurementPaymentService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    public function receivePaymentRequest(array $payload)
    {
        $companyId = (int) ($payload['company_id'] ?? 0);
        $idem = trim((string) ($payload['idempotency_key'] ?? ''));
        $corr = trim((string) ($payload['correlation_id'] ?? ''));
        if ($companyId <= 0) {
            throw new \RuntimeException('company_id required.');
        }
        if ($idem === '') {
            $idem = 'fin-payreq-' . $companyId . '-' . substr(sha1(json_encode($payload)), 0, 12);
        }
        $this->ensureSchema();

        $existing = $this->db->table('finance_procurement_payment_requests')
            ->where('company_id', $companyId)->where('idempotency_key', $idem)->get(1)->getRowArray();
        if (!empty($existing)) {
            return array(
                'finance_request_id' => (string) $existing['id'],
                'id' => (int) $existing['id'],
                'finance_party_id' => (int) ($existing['party_id'] ?? 0),
                'status' => (string) ($existing['status'] ?? ''),
                'eligible_amount' => (float) ($existing['verified_eligible_amount'] ?? $existing['eligible_amount'] ?? 0),
                'approval_status' => (string) ($existing['approval_status'] ?? ''),
                'banking_status' => (string) ($existing['banking_status'] ?? ''),
                'payment_status' => (string) ($existing['payment_status'] ?? ''),
                'correlation_id' => (string) ($existing['correlation_id'] ?? $corr),
                'duplicate' => true,
            );
        }

        $sync = new FinanceProcurementVendorSyncService();
        $mapped = $sync->byProcurementVendor($companyId, (int) ($payload['procurement_vendor_id'] ?? 0));
        if (empty($mapped['found'])) {
            throw new \RuntimeException('Finance party mapping not found for procurement vendor. Submit vendor to Finance first.');
        }
        $partyId = (int) $mapped['finance_party_id'];
        $eligibility = $sync->paymentEligibility($companyId, $partyId);
        if (empty($eligibility['eligible'])) {
            $reason = implode(' ', (array) ($eligibility['reasons'] ?? array('Not eligible')));
            $now = date('Y-m-d H:i:s');
            $this->db->table('finance_procurement_payment_requests')->insert(array(
                'company_id' => $companyId,
                'request_no' => 'FPR-' . date('YmdHis'),
                'procurement_vendor_id' => (int) ($payload['procurement_vendor_id'] ?? 0),
                'party_id' => $partyId,
                'po_id' => (int) ($payload['po_id'] ?? 0) ?: null,
                'po_number' => (string) ($payload['po_number'] ?? ''),
                'payment_schedule_id' => (int) ($payload['payment_schedule_id'] ?? 0) ?: null,
                'request_type' => (string) ($payload['request_type'] ?? ''),
                'trigger_type' => (string) ($payload['trigger_type'] ?? ''),
                'eligible_amount' => (float) ($payload['eligible_amount'] ?? 0),
                'requested_amount' => (float) ($payload['requested_amount'] ?? 0),
                'verified_eligible_amount' => 0,
                'currency' => (string) ($payload['currency'] ?? 'INR'),
                'status' => 'rejected',
                'hold_reason' => $reason,
                'approval_status' => 'rejected',
                'payment_status' => 'rejected',
                'idempotency_key' => $idem,
                'correlation_id' => $corr,
                'payload_json' => json_encode($payload),
                'requested_by' => (int) ($payload['requested_by'] ?? 0) ?: null,
                'requested_at' => date('Y-m-d H:i:s', strtotime((string) ($payload['requested_at'] ?? 'now'))),
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $id = (int) $this->db->insertID();
            $this->callbackProcurement(array_merge($payload, array(
                'finance_request_id' => (string) $id,
                'payment_status' => 'rejected',
                'hold_reason' => $reason,
                'status' => 'rejected',
            )));
            throw new \RuntimeException('Payment request rejected: ' . $reason);
        }

        // Finance independently caps eligible amount (does not trust Proc blindly).
        $requested = (float) ($payload['requested_amount'] ?? 0);
        $claimedEligible = (float) ($payload['eligible_amount'] ?? 0);
        $profile = $eligibility['profile'];
        $verifiedEligible = $claimedEligible > 0 ? $claimedEligible : $requested;
        if (!empty($profile['maximum_advance_amount']) && strtolower((string) ($payload['request_type'] ?? '')) === 'advance') {
            $verifiedEligible = min($verifiedEligible, (float) $profile['maximum_advance_amount']);
        }
        if ($requested > ($verifiedEligible + 0.009)) {
            throw new \RuntimeException('Requested amount exceeds Finance-verified eligible amount.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_procurement_payment_requests')->insert(array(
            'company_id' => $companyId,
            'request_no' => 'FPR-' . date('YmdHis'),
            'procurement_vendor_id' => (int) ($payload['procurement_vendor_id'] ?? 0),
            'party_id' => $partyId,
            'po_id' => (int) ($payload['po_id'] ?? 0) ?: null,
            'po_number' => (string) ($payload['po_number'] ?? ''),
            'payment_schedule_id' => (int) ($payload['payment_schedule_id'] ?? 0) ?: null,
            'request_type' => (string) ($payload['request_type'] ?? ''),
            'trigger_type' => (string) ($payload['trigger_type'] ?? ''),
            'eligible_amount' => $claimedEligible,
            'requested_amount' => $requested,
            'verified_eligible_amount' => $verifiedEligible,
            'currency' => (string) ($payload['currency'] ?? 'INR'),
            'vendor_invoice_id' => !empty($payload['vendor_invoice_id']) ? (int) $payload['vendor_invoice_id'] : null,
            'vendor_invoice_number' => (string) ($payload['vendor_invoice_number'] ?? ''),
            'status' => 'accepted',
            'approval_status' => 'pending_approval',
            'banking_status' => 'not_sent',
            'payment_status' => 'pending_approval',
            'idempotency_key' => $idem,
            'correlation_id' => $corr,
            'payload_json' => json_encode($payload),
            'requested_by' => (int) ($payload['requested_by'] ?? 0) ?: null,
            'requested_at' => date('Y-m-d H:i:s', strtotime((string) ($payload['requested_at'] ?? 'now'))),
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $id = (int) $this->db->insertID();

        $this->callbackProcurement(array_merge($payload, array(
            'finance_request_id' => (string) $id,
            'finance_party_id' => $partyId,
            'payment_status' => 'pending_approval',
            'approval_status' => 'pending_approval',
            'status' => 'accepted',
            'eligible_amount' => $verifiedEligible,
        )));

        return array(
            'finance_request_id' => (string) $id,
            'id' => $id,
            'finance_party_id' => $partyId,
            'status' => 'accepted',
            'eligible_amount' => $verifiedEligible,
            'hold_reason' => '',
            'approval_status' => 'pending_approval',
            'banking_status' => 'not_sent',
            'payment_status' => 'pending_approval',
            'correlation_id' => $corr,
        );
    }

    /**
     * Maker: create payment proposal batch (bill-wise). Does NOT mark invoices paid.
     * Delegates to FinanceApPaymentRunService (authoritative bill-wise engine).
     */
    public function createPaymentBatch($companyId, $userId, array $input)
    {
        if (empty($input['finance_party_id']) && !empty($input['party_id'])) {
            $input['finance_party_id'] = (int) $input['party_id'];
        }
        if (empty($input['currency_code']) && !empty($input['currency'])) {
            $input['currency_code'] = (string) $input['currency'];
        }
        return (new FinanceApPaymentRunService())->createBatch((int) $companyId, (int) $userId, $input);
    }

    public function submitForApproval($companyId, $batchId, $userId)
    {
        return (new FinanceApPaymentRunService())->submit((int) $companyId, (int) $batchId, (int) $userId);
    }

    public function approveBatch($companyId, $batchId, $userId)
    {
        return (new FinanceApPaymentRunService())->approve((int) $companyId, (int) $batchId, (int) $userId);
    }

    public function markSentToBank($companyId, $batchId, $bankingRequestId, $userId)
    {
        $svc = new FinanceApPaymentRunService();
        $batch = $svc->getBatchDetail((int) $companyId, (int) $batchId);
        if (empty($batch['found'])) {
            throw new \RuntimeException('Batch not found.');
        }
        // If already linked, return; else sendToBanking creates the request.
        $row = $batch['batch'];
        if (!empty($row['banking_request_id']) || !empty($row['bank_payment_request_id'])) {
            return $row;
        }
        $result = $svc->sendToBanking((int) $companyId, (int) $batchId, (int) $userId, array(
            'banking_request_id' => (int) $bankingRequestId,
        ));
        return $result['batch'] ?? $result;
    }

    /**
     * Banking confirmation is authoritative. Only then apply allocations + callback.
     */
    public function applyBankConfirmation($companyId, $batchId, array $bank)
    {
        return (new FinanceApPaymentRunService())->applyBankPaid((int) $companyId, (int) $batchId, $bank, (int) ($bank['user_id'] ?? 0));
    }

    /** @deprecated legacy helpers retained for callers that still use private methods below */

    private function applyInvoicePaidSafe($companyId, $invoiceId, $amount)
    {
        $amount = (float) $amount;
        if ($amount <= 0) {
            return;
        }
        // Prefer common Finance AP bill table names without inventing wrong schema.
        foreach (array('finance_ap_bills', 'finance_vendor_bills', 'finance_standalone_ap_invoices') as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            try {
                $bill = $this->db->table($table)->where('id', $invoiceId)->where('company_id', $companyId)->get(1)->getRowArray();
                if (empty($bill)) {
                    continue;
                }
                $paid = (float) ($bill['paid_amount'] ?? 0) + $amount;
                $total = (float) ($bill['total_amount'] ?? ($bill['invoice_amount'] ?? 0));
                $balance = max(0, $total - $paid);
                $update = array('updated_at' => date('Y-m-d H:i:s'));
                $fields = $this->db->getFieldNames($table);
                if (in_array('paid_amount', $fields, true)) {
                    $update['paid_amount'] = $paid;
                }
                if (in_array('balance_due', $fields, true)) {
                    $update['balance_due'] = $balance;
                }
                if (in_array('payment_status', $fields, true)) {
                    $update['payment_status'] = $balance <= 0.009 ? 'paid' : 'partially_paid';
                }
                $this->db->table($table)->where('id', $invoiceId)->update($update);
                return;
            } catch (\Throwable $e) {
            }
        }
    }

    private function transitionBatch($companyId, $batchId, $from, $to, $userId, $note)
    {
        $batch = $this->getBatch($companyId, $batchId);
        if (empty($batch)) {
            throw new \RuntimeException('Batch not found.');
        }
        if (strtolower((string) $batch['status']) !== $from) {
            throw new \RuntimeException('Batch status must be ' . $from . ' (got ' . $batch['status'] . ').');
        }
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update(array(
            'status' => $to,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return $this->getBatch($companyId, $batchId);
    }

    private function getBatch($companyId, $batchId)
    {
        return $this->db->table('finance_ap_payment_batches')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $batchId)
            ->get(1)->getRowArray() ?: array();
    }

    private function listAllocations($batchId)
    {
        return $this->db->table('finance_ap_payment_allocations')
            ->where('payment_batch_id', (int) $batchId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    private function callbackProcurement(array $payload)
    {
        return ModuleApiClient::post(
            ModuleApiClient::procurementBase() . '/finance/payment-status-callback',
            $payload
        );
    }

    private function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $sqlFile = APPPATH . 'Database/Migrations/20260731_finance_vendor_payment_workflow.sql';
        if (is_file($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                if ($stmt === '' || strpos($stmt, '--') === 0) {
                    continue;
                }
                try {
                    $this->db->query($stmt);
                } catch (\Throwable $e) {
                }
            }
        }
        $done = true;
    }
}
