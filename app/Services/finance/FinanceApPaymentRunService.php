<?php

namespace App\Services\finance;

use Config\Finance_Database;
use RuntimeException;

/**
 * Bill-wise AP Payment Run — planning, maker-checker, banking confirmation, apply/reverse.
 * Invoice balances update ONLY after Banking Paid + Applied allocations.
 * PHP 7.4.33 compatible. No vendor/payment rotation.
 */
class FinanceApPaymentRunService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var array<string,array<string,bool>> table => column name map */
    private static $columnCache = array();

    /** Active batch statuses that reserve invoice balance */
    private $reservingStatuses = array(
        'draft', 'pending_approval', 'approved', 'ready_for_bank', 'sent_to_bank',
    );

    public function __construct()
    {
        $this->db = Finance_Database::ci();
        $this->ensureSchema();
    }

    public function listOpenInvoices($companyId, array $filters = array())
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0 || !$this->db->tableExists('finance_ap_purchase_invoices')) {
            return array();
        }

        $q = $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId);

        if (!empty($filters['vendor_id']) && $this->hasColumn('finance_ap_purchase_invoices', 'vendor_id')) {
            $q->where('vendor_id', (int) $filters['vendor_id']);
        }
        if (!empty($filters['vendor_name']) && $this->hasColumn('finance_ap_purchase_invoices', 'vendor_name')) {
            $q->where('vendor_name', (string) $filters['vendor_name']);
        }
        $currencyColumn = $this->firstExistingColumn('finance_ap_purchase_invoices', array('currency_code', 'currency'));
        if (!empty($filters['currency']) && $currencyColumn !== '') {
            $q->where($currencyColumn, (string) $filters['currency']);
        }
        if (!empty($filters['branch_id']) && $this->hasColumn('finance_ap_purchase_invoices', 'branch_id')) {
            $q->where('branch_id', (int) $filters['branch_id']);
        }
        if ($this->hasColumn('finance_ap_purchase_invoices', 'deleted_at')) {
            $q->where('deleted_at', null);
        }

        $rows = $q->orderBy('due_date', 'ASC')->orderBy('id', 'ASC')->get(500)->getResultArray();
        $out = array();
        $today = date('Y-m-d');
        foreach ($rows as $row) {
            $this->recalculateInvoiceBalances($companyId, (int) $row['id'], false);
            $fresh = $this->loadInvoice($companyId, (int) $row['id']);
            if (empty($fresh)) {
                continue;
            }
            $balance = round((float) ($fresh['balance_due'] ?? 0), 2);
            if ($balance <= 0.009) {
                continue;
            }
            $status = strtolower(trim((string) ($fresh['invoice_status'] ?? ($fresh['status'] ?? ($fresh['payment_status'] ?? '')))));
            if (in_array($status, array('cancelled', 'canceled', 'void'), true)) {
                continue;
            }
            if (!empty($fresh['payment_hold']) || stripos($status, 'hold') !== false) {
                if (empty($filters['include_hold'])) {
                    continue;
                }
            }
            $due = (string) ($fresh['due_date'] ?? '');
            $daysOverdue = 0;
            if ($due !== '' && $due < $today) {
                $daysOverdue = (int) floor((strtotime($today) - strtotime($due)) / 86400);
            }
            if (!empty($filters['overdue_only']) && $daysOverdue <= 0) {
                continue;
            }
            if (!empty($filters['due_from']) && $due !== '' && $due < (string) $filters['due_from']) {
                continue;
            }
            if (!empty($filters['due_to']) && $due !== '' && $due > (string) $filters['due_to']) {
                continue;
            }

            $reserved = $this->reservedCashForInvoice($companyId, (int) $fresh['id']);
            $available = max(0, round($balance - $reserved, 2));
            if ($available <= 0.009 && empty($filters['include_reserved'])) {
                continue;
            }

            $creditAvail = 0.0;
            $advanceAvail = 0.0;
            try {
                $net = (new FinanceVendorCreditService($this->db))->calculateNetPayment($companyId, (int) $fresh['id']);
                if (!empty($net['success'])) {
                    foreach ((array) ($net['available_credits'] ?? array()) as $c) {
                        $creditAvail += (float) ($c['balance_amount'] ?? 0);
                    }
                }
            } catch (\Throwable $e) {
            }
            $advanceAvail = (float) ($fresh['advance_available'] ?? 0);

            $out[] = array(
                'invoice_id' => (int) $fresh['id'],
                'vendor_id' => (int) ($fresh['vendor_id'] ?? 0),
                'vendor_name' => (string) ($fresh['vendor_name'] ?? ''),
                'vendor_key' => $this->vendorKey($fresh),
                'invoice_number' => (string) ($fresh['invoice_number'] ?? ''),
                'invoice_date' => (string) ($fresh['invoice_date'] ?? ''),
                'due_date' => $due,
                'days_overdue' => $daysOverdue,
                'po_reference' => (string) ($fresh['po_number'] ?? ($fresh['po_reference'] ?? ($fresh['reference_no'] ?? ''))),
                'invoice_total' => round((float) ($fresh['total_amount'] ?? ($fresh['grand_total'] ?? 0)), 2),
                'paid_amount' => round((float) ($fresh['paid_amount'] ?? 0), 2),
                'balance_due' => $balance,
                'available_to_allocate' => $available,
                'reserved_in_batches' => $reserved,
                'advance_available' => round($advanceAvail, 2),
                'vendor_credit_available' => round($creditAvail, 2),
                'debit_note_available' => round((float) ($fresh['debit_note_adjusted'] ?? 0), 2),
                'tds_amount' => round((float) ($fresh['tds_amount'] ?? 0), 2),
                'retention_amount' => round((float) ($fresh['retention_amount'] ?? 0), 2),
                'currency_code' => (string) ($fresh['currency_code'] ?? ($fresh['currency'] ?? 'INR')),
                'payment_status' => (string) ($fresh['payment_status'] ?? ($fresh['invoice_status'] ?? 'Open')),
                'hold_status' => !empty($fresh['payment_hold']) ? 1 : 0,
                'priority' => (int) ($fresh['payment_priority'] ?? 100),
            );
        }
        return $out;
    }

    public function createBatch($companyId, $userId, array $input)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $partyId = (int) ($input['finance_party_id'] ?? ($input['party_id'] ?? ($input['vendor_id'] ?? 0)));
        $allocations = isset($input['allocations']) && is_array($input['allocations']) ? $input['allocations'] : array();
        $inputVendorName = trim((string) ($input['vendor_name'] ?? ''));
        if ($partyId <= 0 && $inputVendorName === '') {
            throw new RuntimeException('finance_party_id / vendor_id or vendor_name is required.');
        }
        if (empty($allocations)) {
            throw new RuntimeException('At least one bill allocation is required.');
        }

        $idem = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idem === '') {
            $idem = 'apb-' . $companyId . '-' . ($partyId > 0 ? $partyId : substr(sha1(strtolower($inputVendorName)), 0, 8))
                . '-' . substr(sha1(json_encode($allocations)), 0, 12);
        }
        $existing = $this->db->table('finance_ap_payment_batches')
            ->where('company_id', $companyId)
            ->where('idempotency_key', $idem)
            ->get(1)->getRowArray();
        if (!empty($existing)) {
            return array('batch' => $existing, 'allocations' => $this->listAllocations((int) $existing['id']), 'duplicate' => true);
        }

        $currency = (string) ($input['currency_code'] ?? ($input['currency'] ?? 'INR'));
        $vendorName = $inputVendorName;
        $seenInvoices = array();
        $norm = array();
        $selectedTotal = 0.0;
        $cashTotal = 0.0;
        $advanceAdj = 0.0;
        $creditAdj = 0.0;
        $dnAdj = 0.0;
        $tdsTotal = 0.0;
        $retentionTotal = 0.0;
        $roundingTotal = 0.0;

        $this->db->transStart();
        foreach ($allocations as $a) {
            $invoiceId = (int) ($a['invoice_id'] ?? 0);
            if ($invoiceId <= 0) {
                throw new RuntimeException('invoice_id required on each allocation.');
            }
            if (isset($seenInvoices[$invoiceId])) {
                throw new RuntimeException('Invoice #' . $invoiceId . ' is duplicated in this batch.');
            }
            $seenInvoices[$invoiceId] = true;

            $inv = $this->lockInvoice($companyId, $invoiceId);
            $this->assertInvoiceEligibleForBatch($companyId, $inv, $partyId, $currency, $vendorName);

            $balance = round((float) ($inv['balance_due'] ?? 0), 2);
            $reserved = $this->reservedCashForInvoice($companyId, $invoiceId);
            $available = max(0, round($balance - $reserved, 2));

            $cash = round((float) ($a['cash_allocation'] ?? ($a['cash_allocated_amount'] ?? 0)), 2);
            $adv = round((float) ($a['advance_allocation'] ?? ($a['advance_allocated_amount'] ?? 0)), 2);
            $cred = round((float) ($a['credit_allocation'] ?? ($a['credit_allocated_amount'] ?? 0)), 2);
            $dn = round((float) ($a['debit_note_allocation'] ?? ($a['debit_note_allocated_amount'] ?? 0)), 2);
            $tds = round((float) ($a['tds_allocation'] ?? ($a['tds_allocated_amount'] ?? 0)), 2);
            $ret = round((float) ($a['retention_allocation'] ?? ($a['retention_allocated_amount'] ?? 0)), 2);
            $rnd = round((float) ($a['rounding_allocation'] ?? ($a['rounding_allocated_amount'] ?? 0)), 2);
            $settle = round($cash + $adv + $cred + $dn + $tds + $ret + $rnd, 2);

            if ($cash < 0 || $adv < 0 || $cred < 0 || $dn < 0 || $tds < 0 || $ret < 0) {
                throw new RuntimeException('Allocation amounts cannot be negative.');
            }
            if ($settle <= 0) {
                throw new RuntimeException('Settlement amount must be greater than zero for invoice #' . $invoiceId);
            }
            // Cash portion must fit available (non-reserved) balance; non-cash adjustments settle without bank.
            if ($cash > ($available + 0.009)) {
                throw new RuntimeException('Cash allocation exceeds available balance for invoice ' . (string) ($inv['invoice_number'] ?? $invoiceId) . ' (available ' . $available . ').');
            }
            if ($settle > ($balance + 0.05)) {
                throw new RuntimeException('Total settlement exceeds invoice balance for ' . (string) ($inv['invoice_number'] ?? $invoiceId));
            }

            if ($vendorName === '') {
                $vendorName = (string) ($inv['vendor_name'] ?? '');
            }

            $norm[] = array(
                'invoice_id' => $invoiceId,
                'invoice_number' => (string) ($inv['invoice_number'] ?? ''),
                'invoice_total' => round((float) ($inv['total_amount'] ?? ($inv['grand_total'] ?? 0)), 2),
                'invoice_balance_before' => $balance,
                'cash_allocated_amount' => $cash,
                'advance_allocated_amount' => $adv,
                'credit_allocated_amount' => $cred,
                'debit_note_allocated_amount' => $dn,
                'tds_allocated_amount' => $tds,
                'retention_allocated_amount' => $ret,
                'rounding_allocated_amount' => $rnd,
                'total_settlement_amount' => $settle,
                'invoice_balance_after' => max(0, round($balance - $settle, 2)),
                'po_id' => !empty($a['po_id']) ? (int) $a['po_id'] : null,
                'po_schedule_line_id' => !empty($a['po_schedule_line_id']) ? (int) $a['po_schedule_line_id'] : null,
            );

            $selectedTotal += $balance;
            $cashTotal += $cash;
            $advanceAdj += $adv;
            $creditAdj += $cred;
            $dnAdj += $dn;
            $tdsTotal += $tds;
            $retentionTotal += $ret;
            $roundingTotal += $rnd;
        }

        $now = date('Y-m-d H:i:s');
        $batchNo = $this->nextBatchNo($companyId);
        $batchRow = $this->onlyExisting('finance_ap_payment_batches', array(
            'company_id' => $companyId,
            'branch_id' => !empty($input['branch_id']) ? (int) $input['branch_id'] : null,
            'batch_no' => $batchNo,
            'finance_party_id' => $partyId,
            'party_id' => $partyId,
            'procurement_vendor_id' => !empty($input['procurement_vendor_id']) ? (int) $input['procurement_vendor_id'] : null,
            'vendor_name' => $vendorName,
            'currency_code' => $currency,
            'currency' => $currency,
            'selected_invoice_total' => round($selectedTotal, 2),
            'advance_adjustment' => round($advanceAdj, 2),
            'vendor_credit_adjustment' => round($creditAdj, 2),
            'credit_adjustment' => round($creditAdj, 2),
            'debit_note_adjustment' => round($dnAdj, 2),
            'tds_amount' => round($tdsTotal, 2),
            'retention_amount' => round($retentionTotal, 2),
            'rounding_adjustment' => round($roundingTotal, 2),
            'bank_payment_amount' => round($cashTotal, 2),
            'proposed_payment_date' => (string) ($input['proposed_payment_date'] ?? date('Y-m-d')),
            'payment_method' => (string) ($input['payment_method'] ?? 'Bank Transfer'),
            'bank_ledger_id' => !empty($input['bank_ledger_id']) ? (int) $input['bank_ledger_id'] : null,
            'priority' => (int) ($input['priority'] ?? 100),
            'remarks' => (string) ($input['remarks'] ?? ''),
            'status' => 'draft',
            'prepared_by' => $userId > 0 ? $userId : null,
            'idempotency_key' => $idem,
            'correlation_id' => (string) ($input['correlation_id'] ?? ('corr-' . bin2hex(random_bytes(6)))),
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $this->db->table('finance_ap_payment_batches')->insert($batchRow);
        $batchId = (int) $this->db->insertID();

        foreach ($norm as $n) {
            $alloc = $this->onlyExisting('finance_ap_payment_allocations', array(
                'company_id' => $companyId,
                'payment_batch_id' => $batchId,
                'invoice_id' => $n['invoice_id'],
                'invoice_number' => $n['invoice_number'],
                'invoice_total' => $n['invoice_total'],
                'invoice_balance_before' => $n['invoice_balance_before'],
                'balance_before' => $n['invoice_balance_before'],
                'cash_allocation' => $n['cash_allocated_amount'],
                'cash_allocated_amount' => $n['cash_allocated_amount'],
                'advance_allocation' => $n['advance_allocated_amount'],
                'advance_allocated_amount' => $n['advance_allocated_amount'],
                'credit_allocation' => $n['credit_allocated_amount'],
                'credit_allocated_amount' => $n['credit_allocated_amount'],
                'debit_note_allocation' => $n['debit_note_allocated_amount'],
                'debit_note_allocated_amount' => $n['debit_note_allocated_amount'],
                'tds_allocation' => $n['tds_allocated_amount'],
                'tds_allocated_amount' => $n['tds_allocated_amount'],
                'retention_allocation' => $n['retention_allocated_amount'],
                'retention_allocated_amount' => $n['retention_allocated_amount'],
                'rounding_allocated_amount' => $n['rounding_allocated_amount'],
                'total_settlement_amount' => $n['total_settlement_amount'],
                'invoice_balance_after' => $n['invoice_balance_after'],
                'po_id' => $n['po_id'],
                'po_schedule_line_id' => $n['po_schedule_line_id'],
                'allocation_status' => 'reserved',
                'created_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $this->db->table('finance_ap_payment_allocations')->insert($alloc);
            $this->markInvoicePaymentPlanned($companyId, $n['invoice_id']);
        }

        $this->audit($companyId, $userId, 'payment_batch.create', 'payment_batch', (string) $batchId, null, array('batch_no' => $batchNo), 'Created draft payment proposal');
        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Failed to create payment batch.');
        }

        return array(
            'batch' => $this->getBatch($companyId, $batchId),
            'allocations' => $this->listAllocations($batchId),
        );
    }

    public function autoAllocateOldestDue($companyId, $userId, array $input)
    {
        $partyId = (int) ($input['finance_party_id'] ?? ($input['party_id'] ?? ($input['vendor_id'] ?? 0)));
        $vendorName = trim((string) ($input['vendor_name'] ?? ''));
        $cashPool = round((float) ($input['available_cash'] ?? ($input['bank_payment_amount'] ?? 0)), 2);
        if (($partyId <= 0 && $vendorName === '') || $cashPool <= 0) {
            throw new RuntimeException('vendor (id or name) and available_cash are required.');
        }
        $invoices = $this->listOpenInvoices($companyId, array(
            'vendor_id' => $partyId,
            'vendor_name' => $partyId > 0 ? '' : $vendorName,
            'currency' => (string) ($input['currency_code'] ?? ($input['currency'] ?? '')),
            'branch_id' => (int) ($input['branch_id'] ?? 0) ?: null,
        ));
        usort($invoices, function ($a, $b) {
            if ($a['days_overdue'] !== $b['days_overdue']) {
                return $b['days_overdue'] - $a['days_overdue'];
            }
            if ($a['due_date'] !== $b['due_date']) {
                return strcmp($a['due_date'], $b['due_date']);
            }
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] - $b['priority'];
            }
            if ($a['invoice_date'] !== $b['invoice_date']) {
                return strcmp($a['invoice_date'], $b['invoice_date']);
            }
            return $a['invoice_id'] - $b['invoice_id'];
        });

        $remaining = $cashPool;
        $allocations = array();
        foreach ($invoices as $inv) {
            if ($remaining <= 0.009) {
                break;
            }
            $avail = round((float) $inv['available_to_allocate'], 2);
            if ($avail <= 0.009) {
                continue;
            }
            $cash = round(min($remaining, $avail), 2);
            $allocations[] = array(
                'invoice_id' => (int) $inv['invoice_id'],
                'invoice_number' => $inv['invoice_number'],
                'cash_allocation' => $cash,
                'advance_allocation' => 0,
                'credit_allocation' => 0,
                'debit_note_allocation' => 0,
                'tds_allocation' => 0,
                'retention_allocation' => 0,
            );
            $remaining = round($remaining - $cash, 2);
        }
        if (empty($allocations)) {
            throw new RuntimeException('No eligible invoices to allocate.');
        }
        $input['allocations'] = $allocations;
        $input['finance_party_id'] = $partyId;
        if (empty($input['vendor_name']) && !empty($invoices[0]['vendor_name'])) {
            $input['vendor_name'] = $invoices[0]['vendor_name'];
        }
        return $this->createBatch($companyId, $userId, $input);
    }

    public function submit($companyId, $batchId, $userId)
    {
        return $this->transition($companyId, $batchId, $userId, array('draft'), 'pending_approval', 'payment_batch.submit', 'Submitted for approval');
    }

    public function approve($companyId, $batchId, $userId)
    {
        $batch = $this->requireBatch($companyId, $batchId);
        if (strtolower((string) $batch['status']) !== 'pending_approval') {
            throw new RuntimeException('Batch must be Pending Approval.');
        }
        if ((int) ($batch['prepared_by'] ?? 0) > 0 && (int) $batch['prepared_by'] === (int) $userId) {
            throw new RuntimeException('Maker-checker violation: approver cannot be the preparer.');
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->where('company_id', (int) $companyId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'approved',
            'approved_by' => (int) $userId ?: null,
            'approved_at' => $now,
            'updated_at' => $now,
        )));
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'ready_for_bank',
            'updated_at' => $now,
        )));
        $this->audit($companyId, $userId, 'payment_batch.approve', 'payment_batch', (string) $batchId, $batch, array('status' => 'ready_for_bank'), 'Approved');
        return $this->getBatch($companyId, $batchId);
    }

    public function reject($companyId, $batchId, $userId, $reason)
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new RuntimeException('Rejection reason is required.');
        }
        $batch = $this->requireBatch($companyId, $batchId);
        if (!in_array(strtolower((string) $batch['status']), array('pending_approval', 'draft'), true)) {
            throw new RuntimeException('Only draft/pending proposals can be rejected.');
        }
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'rejected',
            'rejected_by' => (int) $userId ?: null,
            'rejected_at' => $now,
            'rejection_reason' => $reason,
            'updated_at' => $now,
        )));
        $this->releaseAllocations($companyId, $batchId, 'cancelled');
        $this->db->transComplete();
        $this->audit($companyId, $userId, 'payment_batch.reject', 'payment_batch', (string) $batchId, $batch, array('status' => 'rejected'), $reason);
        return $this->getBatch($companyId, $batchId);
    }

    public function sendToBanking($companyId, $batchId, $userId, array $input = array())
    {
        $batch = $this->requireBatch($companyId, $batchId);
        $status = strtolower((string) $batch['status']);
        if (!in_array($status, array('approved', 'ready_for_bank'), true)) {
            throw new RuntimeException('Batch must be Approved / Ready for Bank.');
        }
        if (!empty($batch['banking_request_id']) || !empty($batch['bank_payment_request_id'])) {
            return array('batch' => $batch, 'duplicate' => true, 'message' => 'Banking request already linked.');
        }

        $bankRequestId = $this->createBankingRequest($companyId, $batch, $userId, $input);
        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'sent_to_bank',
            'banking_request_id' => $bankRequestId,
            'bank_payment_request_id' => $bankRequestId,
            'updated_at' => $now,
        )));
        $this->audit($companyId, $userId, 'payment_batch.send_banking', 'payment_batch', (string) $batchId, $batch, array('banking_request_id' => $bankRequestId), 'Sent to Banking');
        return array(
            'batch' => $this->getBatch($companyId, $batchId),
            'banking_request_id' => $bankRequestId,
        );
    }

    public function cancel($companyId, $batchId, $userId, $reason)
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new RuntimeException('Cancellation reason is required.');
        }
        $batch = $this->requireBatch($companyId, $batchId);
        $status = strtolower((string) $batch['status']);
        if ($status === 'paid') {
            throw new RuntimeException('Paid payments cannot be cancelled. Use reversal.');
        }
        if (in_array($status, array('cancelled', 'reversed'), true)) {
            throw new RuntimeException('Batch already ' . $status . '.');
        }
        if (!in_array($status, array('draft', 'pending_approval', 'approved', 'ready_for_bank', 'sent_to_bank', 'rejected', 'failed'), true)) {
            throw new RuntimeException('Batch cannot be cancelled from status ' . $status);
        }
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'cancelled',
            'cancelled_by' => (int) $userId ?: null,
            'cancelled_at' => $now,
            'cancellation_reason' => $reason,
            'updated_at' => $now,
        )));
        $this->releaseAllocations($companyId, $batchId, 'cancelled');
        $this->db->transComplete();
        $this->audit($companyId, $userId, 'payment_batch.cancel', 'payment_batch', (string) $batchId, $batch, array('status' => 'cancelled'), $reason);
        return $this->getBatch($companyId, $batchId);
    }

    /**
     * Banking Paid confirmation — authoritative. Applies allocations + posts voucher.
     */
    public function applyBankPaid($companyId, $batchId, array $bank, $userId = 0)
    {
        $companyId = (int) $companyId;
        $batchId = (int) $batchId;
        $batch = $this->requireBatch($companyId, $batchId);

        if (strtolower((string) $batch['status']) === 'paid' && !empty($batch['locked_at'])) {
            return array('batch' => $batch, 'allocations' => $this->listAllocations($batchId), 'duplicate' => true);
        }

        $paidAmount = round((float) ($bank['paid_amount'] ?? ($bank['bank_paid_amount'] ?? 0)), 2);
        $utr = trim((string) ($bank['utr'] ?? ($bank['bank_reference'] ?? ($bank['bank_utr'] ?? ''))));
        $paidAt = (string) ($bank['paid_at'] ?? ($bank['bank_paid_at'] ?? date('Y-m-d H:i:s')));
        if ($paidAmount <= 0) {
            throw new RuntimeException('Bank paid amount is required.');
        }
        if ($utr === '') {
            throw new RuntimeException('Bank UTR / reference is required from Banking & Cash.');
        }

        $proposed = round((float) ($batch['bank_payment_amount'] ?? 0), 2);
        if ($proposed > 0 && $paidAmount + 0.05 < $proposed) {
            $now = date('Y-m-d H:i:s');
            $this->db->transStart();
            $this->db->table('finance_ap_payment_batches')->where('id', $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
                'status' => 'failed',
                'hold_reason' => 'Bank paid amount (' . $paidAmount . ') less than proposed (' . $proposed . ').',
                'bank_reference' => $utr,
                'bank_utr' => $utr,
                'bank_paid_at' => $paidAt,
                'bank_paid_amount' => $paidAmount,
                'updated_at' => $now,
            )));
            $this->releaseAllocations($companyId, $batchId, 'failed');
            $this->db->transComplete();
            throw new RuntimeException('Insufficient bank-paid amount compared with proposed amount. Invoice balances unchanged.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        // Lock batch row
        $locked = $this->db->query(
            'SELECT * FROM finance_ap_payment_batches WHERE id = ? AND company_id = ? FOR UPDATE',
            array($batchId, $companyId)
        )->getRowArray();
        if (!empty($locked) && strtolower((string) ($locked['status'] ?? '')) === 'paid' && !empty($locked['locked_at'])) {
            $this->db->transComplete();
            return array('batch' => $locked, 'duplicate' => true);
        }

        $voucherId = (int) ($bank['voucher_id'] ?? ($batch['voucher_id'] ?? 0));
        if ($voucherId <= 0) {
            $voucherId = $this->postPaymentVoucher($companyId, $batch, $paidAmount, $utr, $paidAt, $userId);
        }

        $allocs = $this->listAllocations($batchId);
        foreach ($allocs as $a) {
            if (strtolower((string) ($a['allocation_status'] ?? '')) === 'applied') {
                continue;
            }
            $this->db->table('finance_ap_payment_allocations')->where('id', (int) $a['id'])->update($this->onlyExisting('finance_ap_payment_allocations', array(
                'allocation_status' => 'applied',
                'applied_at' => $now,
                'updated_at' => $now,
            )));
            $this->recalculateInvoiceBalances($companyId, (int) $a['invoice_id'], true);
        }

        $this->db->table('finance_ap_payment_batches')->where('id', $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'paid',
            'voucher_id' => $voucherId > 0 ? $voucherId : null,
            'bank_reference' => $utr,
            'bank_utr' => $utr,
            'bank_paid_at' => $paidAt,
            'bank_paid_amount' => $paidAmount,
            'locked_at' => $now,
            'updated_at' => $now,
        )));

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Failed applying bank confirmation.');
        }

        $this->audit($companyId, $userId, 'payment_batch.bank_paid', 'payment_batch', (string) $batchId, $batch, array(
            'status' => 'paid',
            'bank_reference' => $utr,
            'voucher_id' => $voucherId,
        ), 'Banking confirmed Paid');

        // Optional procurement callback for schedule lines
        try {
            foreach ($this->listAllocations($batchId) as $a) {
                if (empty($a['po_schedule_line_id'])) {
                    continue;
                }
                ModuleApiClientSafe::paymentCallback(array(
                    'company_id' => $companyId,
                    'payment_schedule_id' => (int) $a['po_schedule_line_id'],
                    'payment_status' => 'paid',
                    'paid_amount' => (float) ($a['cash_allocation'] ?? ($a['cash_allocated_amount'] ?? 0)),
                    'bank_utr' => $utr,
                    'bank_paid_at' => $paidAt,
                    'idempotency_key' => 'apb-paid-' . $batchId . '-' . (int) $a['id'],
                    'correlation_id' => (string) ($batch['correlation_id'] ?? ''),
                ));
            }
        } catch (\Throwable $e) {
        }

        return array(
            'batch' => $this->getBatch($companyId, $batchId),
            'allocations' => $this->listAllocations($batchId),
            'voucher_id' => $voucherId,
        );
    }

    public function applyBankFailed($companyId, $batchId, $reason, $userId = 0)
    {
        $batch = $this->requireBatch($companyId, $batchId);
        if (strtolower((string) $batch['status']) === 'paid') {
            throw new RuntimeException('Cannot fail a Paid batch. Use reversal.');
        }
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'failed',
            'hold_reason' => (string) $reason,
            'updated_at' => $now,
        )));
        $this->releaseAllocations($companyId, $batchId, 'failed');
        $this->db->transComplete();
        $this->audit($companyId, $userId, 'payment_batch.failed', 'payment_batch', (string) $batchId, $batch, array('status' => 'failed'), (string) $reason);
        return $this->getBatch($companyId, $batchId);
    }

    public function reverse($companyId, $batchId, $userId, $reason)
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new RuntimeException('Reversal reason is required.');
        }
        $batch = $this->requireBatch($companyId, $batchId);
        if (strtolower((string) $batch['status']) !== 'paid') {
            throw new RuntimeException('Only Paid batches can be reversed.');
        }
        if (!empty($batch['reversed_at'])) {
            throw new RuntimeException('Batch already reversed.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $allocs = $this->listAllocations($batchId);
        foreach ($allocs as $a) {
            if (strtolower((string) ($a['allocation_status'] ?? '')) !== 'applied') {
                continue;
            }
            $this->db->table('finance_ap_payment_allocations')->where('id', (int) $a['id'])->update($this->onlyExisting('finance_ap_payment_allocations', array(
                'allocation_status' => 'reversed',
                'reversed_at' => $now,
                'reversal_at' => $now,
                'updated_at' => $now,
            )));
            $this->recalculateInvoiceBalances($companyId, (int) $a['invoice_id'], true);
        }

        // Reverse voucher if service available
        $voucherId = (int) ($batch['voucher_id'] ?? 0);
        if ($voucherId > 0) {
            try {
                if (class_exists('\\App\\Services\\finance\\AccountingEngine')) {
                    $engine = new AccountingEngine($this->db);
                    if (method_exists($engine, 'reverseVoucher')) {
                        $engine->reverseVoucher($companyId, $voucherId, $userId, $reason);
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', 'AP payment voucher reverse: ' . $e->getMessage());
            }
        }

        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update($this->onlyExisting('finance_ap_payment_batches', array(
            'status' => 'reversed',
            'reversed_by' => (int) $userId ?: null,
            'reversed_at' => $now,
            'reversal_reason' => $reason,
            'updated_at' => $now,
        )));
        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Reversal failed.');
        }
        $this->audit($companyId, $userId, 'payment_batch.reverse', 'payment_batch', (string) $batchId, $batch, array('status' => 'reversed'), $reason);
        return $this->getBatch($companyId, $batchId);
    }

    public function getBatchDetail($companyId, $batchId)
    {
        $batch = $this->getBatch($companyId, $batchId);
        if (empty($batch)) {
            return array('found' => false);
        }
        return array(
            'found' => true,
            'batch' => $batch,
            'allocations' => $this->listAllocations($batchId),
        );
    }

    public function listBatches($companyId, array $filters = array())
    {
        $q = $this->db->table('finance_ap_payment_batches')->where('company_id', (int) $companyId);
        if (!empty($filters['status'])) {
            $q->where('status', (string) $filters['status']);
        }
        if (!empty($filters['party_id'])) {
            $q->groupStart()
                ->where('finance_party_id', (int) $filters['party_id'])
                ->orWhere('party_id', (int) $filters['party_id'])
                ->groupEnd();
        }
        return $q->orderBy('id', 'DESC')->get(100)->getResultArray();
    }

    /**
     * Recalculate invoice paid_amount / balance_due from Applied allocations only.
     */
    public function recalculateInvoiceBalances($companyId, $invoiceId, $persist = true)
    {
        $companyId = (int) $companyId;
        $invoiceId = (int) $invoiceId;
        $inv = $this->loadInvoice($companyId, $invoiceId);
        if (empty($inv)) {
            return array();
        }
        $total = round((float) ($inv['total_amount'] ?? ($inv['grand_total'] ?? 0)), 2);
        $applied = 0.0;
        if ($this->db->tableExists('finance_ap_payment_allocations')) {
            $rows = $this->db->table('finance_ap_payment_allocations')
                ->where('company_id', $companyId)
                ->where('invoice_id', $invoiceId)
                ->where('allocation_status', 'applied')
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $applied += (float) ($r['total_settlement_amount'] ?? 0);
                if ((float) ($r['total_settlement_amount'] ?? 0) <= 0) {
                    $applied += (float) ($r['cash_allocation'] ?? ($r['cash_allocated_amount'] ?? 0));
                    $applied += (float) ($r['advance_allocation'] ?? ($r['advance_allocated_amount'] ?? 0));
                    $applied += (float) ($r['credit_allocation'] ?? ($r['credit_allocated_amount'] ?? 0));
                    $applied += (float) ($r['debit_note_allocation'] ?? ($r['debit_note_allocated_amount'] ?? 0));
                    $applied += (float) ($r['tds_allocation'] ?? ($r['tds_allocated_amount'] ?? 0));
                    $applied += (float) ($r['retention_allocation'] ?? ($r['retention_allocated_amount'] ?? 0));
                    $applied += (float) ($r['rounding_allocated_amount'] ?? 0);
                }
            }
        }
        $applied = round($applied, 2);
        // Preserve legacy paid if no applied allocations yet (historical).
        $legacyPaid = round((float) ($inv['paid_amount'] ?? 0), 2);
        $hasApplied = $applied > 0.009;
        $paid = $hasApplied ? $applied : $legacyPaid;
        if ($paid > $total) {
            $paid = $total;
        }
        $balance = max(0, round($total - $paid - (float) ($inv['advance_adjusted'] ?? 0) - (float) ($inv['debit_note_adjusted'] ?? 0), 2));
        // If we use applied allocations as source of truth, advance/dn already in settlement.
        if ($hasApplied) {
            $balance = max(0, round($total - $paid, 2));
        }
        $payStatus = 'Open';
        if ($balance <= 0.009 && $paid > 0) {
            $payStatus = 'Paid';
        } elseif ($paid > 0.009) {
            $payStatus = 'Partially Paid';
        } elseif ($this->reservedCashForInvoice($companyId, $invoiceId) > 0.009) {
            $payStatus = 'Payment Planned';
        }

        if ($persist) {
            $this->db->table('finance_ap_purchase_invoices')->where('id', $invoiceId)->where('company_id', $companyId)
                ->update($this->onlyExisting('finance_ap_purchase_invoices', array(
                    'paid_amount' => $paid,
                    'balance_due' => $balance,
                    'payment_status' => $payStatus,
                    'invoice_status' => $payStatus === 'Paid' ? 'Paid' : ($payStatus === 'Partially Paid' ? 'Partially Paid' : (string) ($inv['invoice_status'] ?? 'Open')),
                    'updated_at' => date('Y-m-d H:i:s'),
                )));
        }
        return array('paid_amount' => $paid, 'balance_due' => $balance, 'payment_status' => $payStatus);
    }

    // --- helpers ---

    private function assertInvoiceEligibleForBatch($companyId, array $inv, $partyId, $currency, $vendorName = '')
    {
        if (empty($inv)) {
            throw new RuntimeException('Invoice not found.');
        }
        $vendorId = (int) ($inv['vendor_id'] ?? 0);
        if ($vendorId > 0 && $partyId > 0 && $vendorId !== $partyId) {
            throw new RuntimeException('Invoice vendor does not match payment batch vendor.');
        }
        $invVendorName = trim((string) ($inv['vendor_name'] ?? ''));
        $vendorName = trim((string) $vendorName);
        if ($vendorId <= 0 && $vendorName !== '' && $invVendorName !== '' && strcasecmp($vendorName, $invVendorName) !== 0) {
            throw new RuntimeException('Invoice vendor does not match payment batch vendor.');
        }
        $invCurrency = (string) ($inv['currency_code'] ?? ($inv['currency'] ?? 'INR'));
        if ($currency !== '' && $invCurrency !== '' && strcasecmp($currency, $invCurrency) !== 0) {
            throw new RuntimeException('Invoice currency does not match batch currency.');
        }
        $status = strtolower(trim((string) ($inv['invoice_status'] ?? ($inv['status'] ?? ''))));
        if (in_array($status, array('cancelled', 'canceled', 'void'), true)) {
            throw new RuntimeException('Cancelled invoices cannot be paid.');
        }
        if (!empty($inv['payment_hold'])) {
            throw new RuntimeException('Invoice is on payment hold.');
        }
        $balance = round((float) ($inv['balance_due'] ?? 0), 2);
        if ($balance <= 0.009) {
            throw new RuntimeException('Invoice has no outstanding balance.');
        }
    }

    private function reservedCashForInvoice($companyId, $invoiceId)
    {
        if (!$this->db->tableExists('finance_ap_payment_allocations')) {
            return 0.0;
        }
        $cashColumns = array();
        foreach (array('cash_allocation', 'cash_allocated_amount') as $column) {
            if ($this->hasColumn('finance_ap_payment_allocations', $column)) {
                $cashColumns[] = 'a.' . $column;
            }
        }
        if (empty($cashColumns)) {
            return 0.0;
        }

        $rows = $this->db->table('finance_ap_payment_allocations a')
            ->select(implode(', ', $cashColumns) . ', b.status')
            ->join('finance_ap_payment_batches b', 'b.id = a.payment_batch_id', 'inner')
            ->where('a.company_id', (int) $companyId)
            ->where('a.invoice_id', (int) $invoiceId)
            ->where('a.allocation_status', 'reserved')
            ->whereIn('b.status', $this->reservingStatuses)
            ->get()->getResultArray();
        $sum = 0.0;
        foreach ($rows as $r) {
            $sum += (float) ($r['cash_allocation'] ?? ($r['cash_allocated_amount'] ?? 0));
        }
        return round($sum, 2);
    }

    private function releaseAllocations($companyId, $batchId, $status)
    {
        $allocs = $this->listAllocations($batchId);
        $now = date('Y-m-d H:i:s');
        foreach ($allocs as $a) {
            if (strtolower((string) ($a['allocation_status'] ?? '')) === 'applied') {
                continue; // never un-apply via cancel of unpaid path
            }
            $this->db->table('finance_ap_payment_allocations')->where('id', (int) $a['id'])->update($this->onlyExisting('finance_ap_payment_allocations', array(
                'allocation_status' => $status,
                'updated_at' => $now,
            )));
            $this->recalculateInvoiceBalances($companyId, (int) $a['invoice_id'], true);
        }
    }

    private function markInvoicePaymentPlanned($companyId, $invoiceId)
    {
        $inv = $this->loadInvoice($companyId, $invoiceId);
        if (empty($inv)) {
            return;
        }
        $pay = strtolower((string) ($inv['payment_status'] ?? ''));
        if (in_array($pay, array('paid', 'partially paid'), true)) {
            return;
        }
        $this->db->table('finance_ap_purchase_invoices')->where('id', (int) $invoiceId)->where('company_id', (int) $companyId)
            ->update($this->onlyExisting('finance_ap_purchase_invoices', array(
                'payment_status' => 'Payment Planned',
                'updated_at' => date('Y-m-d H:i:s'),
            )));
    }

    private function createBankingRequest($companyId, array $batch, $userId, array $input)
    {
        if (!$this->db->tableExists('finance_bank_payment_requests')) {
            // Soft link placeholder ID when banking table absent
            return (int) ($batch['id'] ?? 0);
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => $companyId,
            'amount' => (float) ($batch['bank_payment_amount'] ?? 0),
            'payment_amount' => (float) ($batch['bank_payment_amount'] ?? 0),
            'currency' => (string) ($batch['currency_code'] ?? ($batch['currency'] ?? 'INR')),
            'payee_name' => (string) ($batch['vendor_name'] ?? ''),
            'vendor_id' => (int) ($batch['finance_party_id'] ?? ($batch['party_id'] ?? 0)),
            'payment_method' => (string) ($batch['payment_method'] ?? 'Bank Transfer'),
            'requested_payment_date' => (string) ($batch['proposed_payment_date'] ?? date('Y-m-d')),
            'status' => 'pending',
            'payment_status' => 'pending',
            'source_module' => 'accounts-payable',
            'source_type' => 'ap_payment_batch',
            'source_id' => (int) ($batch['id'] ?? 0),
            'reference_no' => (string) ($batch['batch_no'] ?? ''),
            'remarks' => 'AP payment batch ' . (string) ($batch['batch_no'] ?? ''),
            'created_by' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $row = $this->onlyExisting('finance_bank_payment_requests', $row);
        $this->db->table('finance_bank_payment_requests')->insert($row);
        return (int) $this->db->insertID();
    }

    private function postPaymentVoucher($companyId, array $batch, $paidAmount, $utr, $paidAt, $userId)
    {
        // Multi-bill voucher: no single invoice_reference; balances come from Applied allocations only.
        try {
            $payload = array(
                'company_id' => $companyId,
                'vendor_id' => (int) ($batch['finance_party_id'] ?? ($batch['party_id'] ?? 0)),
                'vendor_name' => (string) ($batch['vendor_name'] ?? ''),
                'amount' => $paidAmount,
                'payment_date' => substr((string) $paidAt, 0, 10),
                'payment_method' => (string) ($batch['payment_method'] ?? 'Bank Transfer'),
                'reference_number' => $utr,
                'bank_reference' => $utr,
                'invoice_reference' => '',
                'payment_status' => 'Paid',
                'approval_status' => 'Approved',
                'source_module' => 'ap_payment_batch',
                'source_type' => 'ap_payment_batch',
                'idempotency_key' => 'voucher-batch-' . (int) ($batch['id'] ?? 0),
                'from_banking_confirm' => 1,
                'apply_bill_balances' => 0,
            );
            $svc = new FinanceStandaloneApWorkflowService();
            $result = $svc->createVendorPayment($companyId, $payload, $userId, false);
            $voucherId = (int) ($result['payment_voucher']['id'] ?? ($result['voucher_id'] ?? 0));
            if ($voucherId <= 0 && !empty($result['payment']['source_voucher_id'])) {
                $voucherId = (int) $result['payment']['source_voucher_id'];
            }
            if ($voucherId > 0 && class_exists('\\App\\Services\\finance\\AccountingEngine')) {
                try {
                    $engine = new AccountingEngine($this->db);
                    if (method_exists($engine, 'postExistingVoucher')) {
                        $engine->postExistingVoucher($companyId, $voucherId, $userId, array(
                            'direct_post' => false,
                            'from_banking_confirm' => true,
                        ));
                    }
                } catch (\Throwable $e) {
                    log_message('warning', 'AP batch voucher post: ' . $e->getMessage());
                }
            }
            return $voucherId;
        } catch (\Throwable $e) {
            log_message('error', 'AP batch voucher create failed: ' . $e->getMessage());
            return 0;
        }
    }

    private function transition($companyId, $batchId, $userId, array $from, $to, $action, $note)
    {
        $batch = $this->requireBatch($companyId, $batchId);
        if (!in_array(strtolower((string) $batch['status']), $from, true)) {
            throw new RuntimeException('Invalid status transition from ' . $batch['status'] . ' to ' . $to);
        }
        $extra = array('status' => $to, 'updated_at' => date('Y-m-d H:i:s'));
        if ($to === 'pending_approval') {
            $extra['submitted_by'] = (int) $userId ?: null;
            $extra['submitted_at'] = date('Y-m-d H:i:s');
        }
        $this->db->table('finance_ap_payment_batches')->where('id', (int) $batchId)->update($this->onlyExisting('finance_ap_payment_batches', $extra));
        $this->audit($companyId, $userId, $action, 'payment_batch', (string) $batchId, $batch, $extra, $note);
        return $this->getBatch($companyId, $batchId);
    }

    private function nextBatchNo($companyId)
    {
        $prefix = 'APB-' . date('Ymd') . '-';
        $last = $this->db->table('finance_ap_payment_batches')
            ->select('batch_no')
            ->where('company_id', (int) $companyId)
            ->like('batch_no', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
        $seq = 1;
        if (!empty($last['batch_no'])) {
            $parts = explode('-', (string) $last['batch_no']);
            $seq = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function lockInvoice($companyId, $invoiceId)
    {
        try {
            $row = $this->db->query(
                'SELECT * FROM finance_ap_purchase_invoices WHERE id = ? AND company_id = ? FOR UPDATE',
                array((int) $invoiceId, (int) $companyId)
            )->getRowArray();
            if (!empty($row)) {
                return $row;
            }
        } catch (\Throwable $e) {
        }
        return $this->loadInvoice($companyId, $invoiceId);
    }

    private function loadInvoice($companyId, $invoiceId)
    {
        if (!$this->db->tableExists('finance_ap_purchase_invoices')) {
            return array();
        }
        return $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $invoiceId)
            ->get(1)->getRowArray() ?: array();
    }

    private function requireBatch($companyId, $batchId)
    {
        $batch = $this->getBatch($companyId, $batchId);
        if (empty($batch)) {
            throw new RuntimeException('Payment batch not found.');
        }
        return $batch;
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

    private function audit($companyId, $userId, $action, $entityType, $entityId, $before, $after, $reason)
    {
        if (!$this->db->tableExists('finance_ap_payment_audit')) {
            return;
        }
        $this->db->table('finance_ap_payment_audit')->insert(array(
            'company_id' => (int) $companyId,
            'actor_user_id' => $userId > 0 ? (int) $userId : null,
            'action' => (string) $action,
            'entity_type' => (string) $entityType,
            'entity_id' => (string) $entityId,
            'before_json' => $before !== null ? json_encode($before) : null,
            'after_json' => $after !== null ? json_encode($after) : null,
            'reason' => (string) $reason,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $sqlFile = APPPATH . 'Database/Migrations/20260731_finance_ap_billwise_payment_run.sql';
        if (is_file($sqlFile)) {
            $raw = file_get_contents($sqlFile);
            foreach (array_filter(array_map('trim', explode(';', $raw))) as $stmt) {
                $lines = preg_split("/\r\n|\n|\r/", $stmt);
                $kept = array();
                foreach ($lines as $line) {
                    $trim = ltrim($line);
                    if ($trim === '' || strpos($trim, '--') === 0) {
                        continue;
                    }
                    $kept[] = $line;
                }
                $stmt = trim(implode("\n", $kept));
                if ($stmt === '') {
                    continue;
                }
                try {
                    $this->db->query($stmt);
                } catch (\Throwable $e) {
                }
            }
        }
        // Also ensure prior foundation tables
        $prev = APPPATH . 'Database/Migrations/20260731_finance_vendor_payment_workflow.sql';
        if (is_file($prev)) {
            $raw = file_get_contents($prev);
            foreach (array_filter(array_map('trim', explode(';', $raw))) as $stmt) {
                $lines = preg_split("/\r\n|\n|\r/", $stmt);
                $kept = array();
                foreach ($lines as $line) {
                    $trim = ltrim($line);
                    if ($trim === '' || strpos($trim, '--') === 0) {
                        continue;
                    }
                    $kept[] = $line;
                }
                $stmt = trim(implode("\n", $kept));
                if ($stmt === '') {
                    continue;
                }
                try {
                    $this->db->query($stmt);
                } catch (\Throwable $e) {
                }
            }
        }
        $this->ensureAdditiveColumns();
        $done = true;
    }

    /**
     * The batch/allocation tables can predate this feature with a reduced column
     * set, in which case CREATE TABLE IF NOT EXISTS adds nothing. Add whatever is
     * missing so allocations, approvals and reversals keep their full audit trail.
     */
    private function ensureAdditiveColumns()
    {
        $specFile = APPPATH . 'Database/Migrations/20260731_finance_ap_billwise_payment_columns.php';
        if (!is_file($specFile)) {
            return;
        }
        $spec = include $specFile;
        if (!is_array($spec)) {
            return;
        }

        foreach ((array) ($spec['columns'] ?? array()) as $table => $columns) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            $existing = array();
            try {
                $existing = array_flip($this->db->getFieldNames($table));
            } catch (\Throwable $e) {
                continue;
            }
            foreach ($columns as $column => $definition) {
                if (isset($existing[$column])) {
                    continue;
                }
                try {
                    $this->db->query('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
                } catch (\Throwable $e) {
                    log_message('warning', 'AP payment schema add column ' . $table . '.' . $column . ': ' . $e->getMessage());
                }
            }
        }

        foreach ((array) ($spec['indexes'] ?? array()) as $table => $indexes) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            $existing = array();
            try {
                foreach ($this->db->query('SHOW INDEX FROM `' . $table . '`')->getResultArray() as $row) {
                    $existing[(string) ($row['Key_name'] ?? '')] = true;
                }
            } catch (\Throwable $e) {
                continue;
            }
            foreach ($indexes as $name => $definition) {
                if (isset($existing[$name])) {
                    continue;
                }
                $named = str_replace(
                    array('UNIQUE (', 'INDEX ('),
                    array('UNIQUE KEY `' . $name . '` (', 'INDEX `' . $name . '` ('),
                    $definition
                );
                try {
                    $this->db->query('ALTER TABLE `' . $table . '` ADD ' . $named);
                } catch (\Throwable $e) {
                    log_message('warning', 'AP payment schema add index ' . $table . '.' . $name . ': ' . $e->getMessage());
                }
            }
        }

        $this->resetColumnCache();
    }

    private function hasColumn($table, $column)
    {
        return $this->onlyExisting($table, array($column => 1)) !== array();
    }

    private function firstExistingColumn($table, array $candidates)
    {
        foreach ($candidates as $column) {
            if ($this->hasColumn($table, $column)) {
                return $column;
            }
        }
        return '';
    }

    /**
     * Vendors are keyed by finance party id when present; legacy invoices carry
     * only vendor_name, so fall back to a name key instead of dropping the bill.
     */
    private function vendorKey(array $invoice)
    {
        $vendorId = (int) ($invoice['vendor_id'] ?? ($invoice['party_id'] ?? 0));
        if ($vendorId > 0) {
            return 'id:' . $vendorId;
        }
        $name = trim((string) ($invoice['vendor_name'] ?? ''));
        return $name !== '' ? 'name:' . strtolower($name) : '';
    }

    private function resetColumnCache()
    {
        self::$columnCache = array();
    }

    private function onlyExisting($table, array $data)
    {
        if (!isset(self::$columnCache[$table])) {
            self::$columnCache[$table] = array();
            try {
                if ($this->db->tableExists($table)) {
                    foreach ($this->db->getFieldNames($table) as $f) {
                        self::$columnCache[$table][$f] = true;
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        if (empty(self::$columnCache[$table])) {
            return $data;
        }
        $out = array();
        foreach ($data as $k => $v) {
            if (isset(self::$columnCache[$table][$k])) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}

/**
 * Tiny safe wrapper so PaymentRun does not hard-depend on ModuleApiClient load failures.
 */
class ModuleApiClientSafe
{
    public static function paymentCallback(array $payload)
    {
        if (!class_exists('\\App\\Services\\integration\\ModuleApiClient')) {
            return array('success' => false);
        }
        $base = \App\Services\integration\ModuleApiClient::procurementBase();
        return \App\Services\integration\ModuleApiClient::post($base . '/finance/payment-status-callback', $payload);
    }
}
