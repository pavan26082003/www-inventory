<?php

namespace App\Services\finance;

use App\Models\finance\FinanceVendorCreditAllocationModel;
use App\Models\finance\FinanceVendorCreditModel;
use App\Models\finance\FinanceVendorRefundModel;
use App\Models\finance\FinanceVouchersModel;
use Config\Finance_Database;

/**
 * Vendor credit approve / allocate / reverse + AP net-payment calculation.
 *
 * Allocation rules enforced:
 *   - Same company, same vendor, same currency (no silent FX)
 *   - Credit must be approved with sufficient remaining balance
 *   - Invoice must be posted/open with sufficient outstanding
 *   - Invoice gross is NEVER reduced — credit_note_adjusted tracks the allocation
 *   - Supports 1:1, 1:N, N:1, partial, and reversal
 *   - Database transaction + FOR UPDATE locks prevent over-allocation
 *   - Idempotent on allocation idempotency_key
 *
 * PHP 7.4 compatible. Finance DB only.
 */
class FinanceVendorCreditService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceVendorCreditModel */
    protected $credits;

    /** @var FinanceVendorCreditAllocationModel */
    protected $allocations;

    /** @var FinanceVendorRefundModel */
    protected $refunds;

    /** @var FinanceLedgerResolutionService */
    protected $ledgers;

    /** @var FinanceVendorSettlementCallbackMirService */
    protected $callbacks;

    /** @var FinanceAuditService */
    protected $audit;

    /** @var FinancePostingControlService */
    protected $postingControl;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->credits = new FinanceVendorCreditModel();
        $this->allocations = new FinanceVendorCreditAllocationModel();
        $this->refunds = new FinanceVendorRefundModel();
        $this->ledgers = new FinanceLedgerResolutionService($this->db);
        $this->callbacks = new FinanceVendorSettlementCallbackMirService();
        $this->audit = new FinanceAuditService($this->db);
        $this->postingControl = new FinancePostingControlService($this->db);
    }

    public function approveCredit(int $companyId, int $userId, int $creditId): array
    {
        $credit = $this->credits->findForCompany($companyId, $creditId);
        if (empty($credit['id'])) {
            return array('success' => false, 'message' => 'Vendor credit not found.');
        }
        if ((string) $credit['status'] === FinanceVendorCreditModel::STATUS_APPROVED) {
            return array('success' => true, 'message' => 'Already approved.', 'credit' => $credit, 'idempotent' => true);
        }
        if ((string) $credit['status'] !== FinanceVendorCreditModel::STATUS_PENDING_APPROVAL) {
            return array('success' => false, 'message' => 'Only pending credits can be approved. Current status: ' . $credit['status']);
        }

        $this->assertMakerChecker($companyId, $userId, $credit, 'approve');

        // Post adjustment voucher if not already linked: Dr Vendor Payable / Cr Refund Receivable
        // (releases the recognized entitlement into available credit — books stay balanced).
        // When recognition already reduced AP, this is a memo/status change only if a voucher exists.
        $voucherResult = array();
        if (empty($credit['voucher_id'])) {
            $voucherResult = $this->postCreditAvailabilityVoucher($companyId, $userId, $credit);
            if (empty($voucherResult['success']) && empty($voucherResult['skipped'])) {
                return $voucherResult;
            }
        }

        $update = array(
            'status' => FinanceVendorCreditModel::STATUS_APPROVED,
            'approved_by' => $userId > 0 ? $userId : null,
            'approved_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($voucherResult['voucher_id'])) {
            $update['voucher_id'] = (int) $voucherResult['voucher_id'];
            $update['voucher_no'] = (string) ($voucherResult['voucher_no'] ?? '');
            $update['ledger_resolution_json'] = json_encode($voucherResult['ledger_resolution'] ?? array());
        }

        $this->credits->updateCredit($companyId, $creditId, $update);
        $credit = $this->credits->findForCompany($companyId, $creditId);

        $this->audit->log($companyId, 'vendor_credit', $creditId, 'approve', array(), $credit, $userId, 'Vendor credit approved');
        $this->publishCallback('finance.vendor_credit.approved', $companyId, $userId, $credit);

        return array('success' => true, 'message' => 'Vendor credit approved.', 'credit' => $credit, 'voucher' => $voucherResult);
    }

    /**
     * Allocate credit to one invoice. Call repeatedly for one-to-many.
     * Multiple credits against one invoice are also supported (separate calls).
     */
    public function allocateToInvoice(int $companyId, int $userId, int $creditId, int $invoiceId, float $amount, array $input = array()): array
    {
        $this->db->transStart();
        try {
            $result = $this->executeAllocation($companyId, $userId, $creditId, $invoiceId, $amount, $input);
            $this->db->transComplete();
            if (!$this->db->transStatus()) {
                throw new \RuntimeException('Allocation transaction failed.');
            }
            return $result;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Allocate multiple credits to one invoice atomically (payment / settle flow).
     *
     * $allocations: [ ['credit_id' => int, 'amount' => float, 'idempotency_key' => ?string], ... ]
     */
    public function allocateBatch(int $companyId, int $userId, int $invoiceId, array $allocations, array $input = array()): array
    {
        $allocations = array_values(array_filter($allocations, function ($row) {
            return is_array($row) && (int) ($row['credit_id'] ?? 0) > 0 && round((float) ($row['amount'] ?? 0), 2) > 0;
        }));
        if ($invoiceId <= 0) {
            return array('success' => false, 'message' => 'invoice_id is required.');
        }
        if (empty($allocations)) {
            return array('success' => true, 'message' => 'No credit allocations to apply.', 'allocations' => array(), 'net_payment' => $this->calculateNetPayment($companyId, $invoiceId));
        }

        $prefix = trim((string) ($input['idempotency_prefix'] ?? ''));
        if ($prefix === '') {
            $prefix = 'fvca-batch:' . $companyId . ':inv:' . $invoiceId;
        }

        $this->db->transStart();
        try {
            $applied = array();
            $idx = 0;
            foreach ($allocations as $row) {
                $creditId = (int) ($row['credit_id'] ?? 0);
                $amount = round((float) ($row['amount'] ?? 0), 2);
                $rowInput = $input;
                if (empty($rowInput['idempotency_key'])) {
                    $rowInput['idempotency_key'] = trim((string) ($row['idempotency_key'] ?? ''));
                }
                if ($rowInput['idempotency_key'] === '') {
                    $rowInput['idempotency_key'] = $prefix . ':credit:' . $creditId . ':amt:' . number_format($amount, 2, '.', '') . ':idx:' . $idx;
                }
                $result = $this->executeAllocation($companyId, $userId, $creditId, $invoiceId, $amount, $rowInput, false);
                $applied[] = $result;
                $idx++;
            }

            $this->db->transComplete();
            if (!$this->db->transStatus()) {
                throw new \RuntimeException('Batch allocation transaction failed.');
            }

            return array(
                'success' => true,
                'message' => count($applied) . ' vendor credit allocation(s) applied.',
                'allocations' => $applied,
                'net_payment' => $this->calculateNetPayment($companyId, $invoiceId),
            );
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Core allocation logic — caller owns the DB transaction.
     */
    protected function executeAllocation(int $companyId, int $userId, int $creditId, int $invoiceId, float $amount, array $input = array(), $publishEvents = true): array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new \RuntimeException('Allocation amount must be greater than zero.');
        }

        $idem = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idem === '') {
            $idem = 'fvca:' . $companyId . ':credit:' . $creditId . ':inv:' . $invoiceId . ':amt:' . number_format($amount, 2, '.', '');
        }

        $existing = $this->allocations->findByIdempotencyKey($idem);
        if (!empty($existing['id'])) {
            return array('success' => true, 'message' => 'Allocation already applied (idempotent).', 'allocation' => $existing, 'idempotent' => true);
        }

        $credit = $this->credits->lockForUpdate($companyId, $creditId);
        if (empty($credit['id'])) {
            throw new \RuntimeException('Vendor credit not found.');
        }
        if ((string) $credit['status'] !== FinanceVendorCreditModel::STATUS_APPROVED) {
            throw new \RuntimeException('Credit must be approved before allocation. Current status: ' . $credit['status']);
        }

        $this->assertMakerChecker($companyId, $userId, $credit, 'allocate');

        $remaining = round((float) $credit['total_amount'] - (float) $credit['allocated_amount'], 2);
        if ($amount - $remaining > 0.009) {
            throw new \RuntimeException('Insufficient credit balance. Remaining: ' . number_format($remaining, 2) . ', requested: ' . number_format($amount, 2));
        }

        $invoice = $this->lockInvoice($companyId, $invoiceId);
        if (empty($invoice['id'])) {
            throw new \RuntimeException('AP invoice not found.');
        }
        if (!empty($invoice['deleted_at'])) {
            throw new \RuntimeException('AP invoice is deleted.');
        }

        $creditVendor = (int) ($credit['vendor_id'] ?? 0);
        $invoiceVendor = (int) ($invoice['vendor_id'] ?? 0);
        if ($creditVendor > 0 && $invoiceVendor > 0 && $creditVendor !== $invoiceVendor) {
            throw new \RuntimeException('Credit vendor does not match invoice vendor.');
        }

        $creditCurrency = strtoupper((string) ($credit['currency_code'] ?? 'INR'));
        $invoiceCurrency = strtoupper((string) ($invoice['currency'] ?? 'INR'));
        if ($creditCurrency !== $invoiceCurrency) {
            throw new \RuntimeException('Currency mismatch (credit ' . $creditCurrency . ' vs invoice ' . $invoiceCurrency . '). Approved FX conversion is not configured.');
        }

        $outstanding = $this->invoiceOutstanding($invoice);
        if ($amount - $outstanding > 0.009) {
            throw new \RuntimeException('Allocation exceeds invoice outstanding. Outstanding: ' . number_format($outstanding, 2) . ', requested: ' . number_format($amount, 2));
        }

        $audit = array();
        $vendorControl = $this->ledgers->resolveVendorControlLedger($companyId, $creditVendor, $audit);
        $refundRecv = $this->ledgers->resolveRefundReceivableLedger($companyId, $audit);
        $resolution = array('coa_source' => 'finance_gl_accounts', 'vendor_control' => $vendorControl, 'refund_receivable' => $refundRecv, 'audit' => $audit);

        $skipGl = $this->shouldSkipAllocationGl($companyId, $credit);
        $voucher = array('id' => 0, 'voucher_no' => '');
        if (!empty($skipGl['skip'])) {
            $voucher = array(
                'id' => (int) ($skipGl['voucher_id'] ?? 0),
                'voucher_no' => (string) ($skipGl['voucher_no'] ?? ''),
                'skipped_gl' => true,
                'skip_reason' => (string) ($skipGl['reason'] ?? ''),
            );
            $resolution['gl_skipped'] = true;
            $resolution['skip_reason'] = (string) ($skipGl['reason'] ?? '');
        } else {
            $idemRef = 'VCA-' . $creditId . '-' . $invoiceId . '-' . substr(md5($idem), 0, 8);
            $existingVoucher = $this->findVoucherByReference($companyId, $idemRef);
            if (!empty($existingVoucher['id'])) {
                $voucher = $existingVoucher;
            } else {
                $voucherModel = new FinanceVouchersModel();
                $voucher = $voucherModel->saveVoucher(array(
                    'company_id' => $companyId,
                    'voucher_type' => 'adjustment',
                    'voucher_date' => date('Y-m-d'),
                    'party_id' => $creditVendor ?: null,
                    'party_name' => (string) ($credit['vendor_name'] ?? $invoice['vendor_name'] ?? ''),
                    'reference_no' => $idemRef,
                    'amount' => $amount,
                    'debit_account_name' => (string) $vendorControl['name'],
                    'debit_account_id' => (int) $vendorControl['id'],
                    'credit_account_name' => (string) $refundRecv['name'],
                    'credit_account_id' => (int) $refundRecv['id'],
                    'narration' => 'Apply vendor credit ' . ((string) ($credit['credit_no'] ?? ('#' . $creditId))) . ' to invoice ' . ((string) ($invoice['invoice_number'] ?? ('#' . $invoiceId))),
                    'status' => 'posted',
                    'source_module' => 'vendor_settlement',
                    'source_type' => 'credit_allocation',
                    'source_id' => $creditId,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'posted_by' => $userId,
                ));
            }
        }

        $insert = $this->allocations->insertAllocation(array(
            'company_id' => $companyId,
            'credit_id' => $creditId,
            'invoice_id' => $invoiceId,
            'invoice_number' => (string) ($invoice['invoice_number'] ?? ''),
            'vendor_id' => $creditVendor ?: $invoiceVendor,
            'currency_code' => $creditCurrency,
            'allocated_amount' => $amount,
            'status' => FinanceVendorCreditAllocationModel::STATUS_APPLIED,
            'voucher_id' => (int) ($voucher['id'] ?? 0),
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'idempotency_key' => $idem,
            'created_by' => $userId > 0 ? $userId : null,
        ));

        if (empty($insert['created']) && !empty($insert['row']['id'])) {
            return array('success' => true, 'message' => 'Allocation already applied (idempotent).', 'allocation' => $insert['row'], 'idempotent' => true);
        }

        $newAllocated = round((float) $credit['allocated_amount'] + $amount, 2);
        $creditStatus = ($newAllocated + 0.009 >= (float) $credit['total_amount'])
            ? FinanceVendorCreditModel::STATUS_EXHAUSTED
            : FinanceVendorCreditModel::STATUS_APPROVED;
        $this->credits->updateCredit($companyId, $creditId, array(
            'allocated_amount' => $newAllocated,
            'status' => $creditStatus,
        ));

        $this->applyCreditToInvoiceBalance($companyId, $invoice, $amount, $userId);

        $allocation = $insert['row'];
        $credit = $this->credits->findForCompany($companyId, $creditId);
        if ($publishEvents) {
            $this->audit->log($companyId, 'vendor_credit_allocation', (int) $allocation['id'], 'allocate', array(), $allocation, $userId, 'Allocated ' . $amount);
            $this->publishCallback('finance.vendor_credit.allocated', $companyId, $userId, array_merge($credit, array(
                'allocation_id' => (int) $allocation['id'],
                'financial_status' => 'vendor_credit_allocated',
                'reference_type' => 'finance_vendor_credit_allocation',
                'reference_id' => (int) $allocation['id'],
            )));
            if ($creditStatus === FinanceVendorCreditModel::STATUS_EXHAUSTED) {
                $this->publishCallback('finance.vendor_credit.exhausted', $companyId, $userId, array_merge($credit, array(
                    'financial_status' => 'vendor_credit_exhausted',
                )));
            }
        }

        return array(
            'success' => true,
            'message' => !empty($skipGl['skip'])
                ? 'Vendor credit allocated (open-item; no duplicate GL).'
                : 'Vendor credit allocated. Invoice gross unchanged; credit_note_adjusted increased.',
            'allocation' => $allocation,
            'credit' => $credit,
            'voucher' => $voucher,
            'ledger_resolution' => $resolution,
            'net_payment' => $this->calculateNetPayment($companyId, $invoiceId),
        );
    }

    public function reverseAllocation(int $companyId, int $userId, int $allocationId, string $reason = ''): array
    {
        $this->db->transStart();
        try {
            $allocation = $this->allocations->lockForUpdate($companyId, $allocationId);
            if (empty($allocation['id'])) {
                throw new \RuntimeException('Allocation not found.');
            }
            if ((string) $allocation['status'] === FinanceVendorCreditAllocationModel::STATUS_REVERSED) {
                $this->db->transComplete();
                return array('success' => true, 'message' => 'Already reversed.', 'allocation' => $allocation, 'idempotent' => true);
            }

            $creditId = (int) $allocation['credit_id'];
            $credit = $this->credits->lockForUpdate($companyId, $creditId);
            if (empty($credit['id'])) {
                throw new \RuntimeException('Vendor credit not found for allocation.');
            }

            $this->assertMakerChecker($companyId, $userId, $credit, 'reverse');

            $amount = round((float) $allocation['allocated_amount'], 2);
            $audit = array();
            $vendorControl = $this->ledgers->resolveVendorControlLedger($companyId, (int) ($credit['vendor_id'] ?? 0), $audit);
            $refundRecv = $this->ledgers->resolveRefundReceivableLedger($companyId, $audit);

            $idemRef = 'VCA-REV-' . $allocationId;
            $existingVoucher = $this->findVoucherByReference($companyId, $idemRef);
            if (!empty($existingVoucher['id'])) {
                $voucher = $existingVoucher;
            } else {
                $voucherModel = new FinanceVouchersModel();
                // Reverse: Dr Refund Receivable / Cr Vendor Payable
                $voucher = $voucherModel->saveVoucher(array(
                    'company_id' => $companyId,
                    'voucher_type' => 'adjustment',
                    'voucher_date' => date('Y-m-d'),
                    'party_id' => (int) ($credit['vendor_id'] ?? 0) ?: null,
                    'party_name' => (string) ($credit['vendor_name'] ?? ''),
                    'reference_no' => $idemRef,
                    'amount' => $amount,
                    'debit_account_name' => (string) $refundRecv['name'],
                    'debit_account_id' => (int) $refundRecv['id'],
                    'credit_account_name' => (string) $vendorControl['name'],
                    'credit_account_id' => (int) $vendorControl['id'],
                    'narration' => 'Reverse vendor credit allocation #' . $allocationId . ($reason !== '' ? (': ' . $reason) : ''),
                    'status' => 'posted',
                    'source_module' => 'vendor_settlement',
                    'source_type' => 'credit_allocation_reversal',
                    'source_id' => $allocationId,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'posted_by' => $userId,
                ));
            }

            $this->allocations->updateAllocation($companyId, $allocationId, array(
                'status' => FinanceVendorCreditAllocationModel::STATUS_REVERSED,
                'reversal_voucher_id' => (int) ($voucher['id'] ?? 0),
                'reversal_voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
                'reversal_reason' => $reason !== '' ? $reason : null,
                'reversed_at' => date('Y-m-d H:i:s'),
                'reversed_by' => $userId > 0 ? $userId : null,
            ));

            $newAllocated = round(max(0, (float) $credit['allocated_amount'] - $amount), 2);
            $this->credits->updateCredit($companyId, $creditId, array(
                'allocated_amount' => $newAllocated,
                'status' => FinanceVendorCreditModel::STATUS_APPROVED,
            ));

            $invoice = $this->lockInvoice($companyId, (int) $allocation['invoice_id']);
            if (!empty($invoice['id'])) {
                $this->applyCreditToInvoiceBalance($companyId, $invoice, -1 * $amount, $userId);
            }

            $this->db->transComplete();
            if (!$this->db->transStatus()) {
                throw new \RuntimeException('Reversal transaction failed.');
            }

            $allocation = $this->allocations->findForCompany($companyId, $allocationId);
            $credit = $this->credits->findForCompany($companyId, $creditId);
            $this->audit->log($companyId, 'vendor_credit_allocation', $allocationId, 'reverse', array(), $allocation, $userId, $reason);
            $this->publishCallback('finance.vendor_credit.reversed', $companyId, $userId, array_merge($credit, array(
                'allocation_id' => $allocationId,
                'financial_status' => 'vendor_credit_allocation_reversed',
            )));

            return array(
                'success' => true,
                'message' => 'Allocation reversed.',
                'allocation' => $allocation,
                'credit' => $credit,
                'voucher' => $voucher,
            );
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * AP net-payment panel data.
     * Invoice stays at gross; net payable = gross - paid - advances - debit notes - credit allocations.
     */
    public function calculateNetPayment(int $companyId, int $invoiceId): array
    {
        $invoice = $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId)
            ->where('id', $invoiceId)
            ->get(1)
            ->getRowArray();
        if (empty($invoice['id'])) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }

        $gross = round((float) ($invoice['total_amount'] ?? 0), 2);
        $paid = round((float) ($invoice['paid_amount'] ?? 0), 2);
        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($invoice['debit_note_adjusted'] ?? 0), 2);
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0), 2);
        // Prefer live sum of applied allocations if the column is stale.
        $liveCn = $this->allocations->sumAppliedForInvoice($companyId, $invoiceId);
        if ($liveCn > $cn) {
            $cn = $liveCn;
        }

        $netPayable = round(max(0, $gross - $paid - $advance - $dn - $cn), 2);
        $availableCredits = array();
        $vendorId = (int) ($invoice['vendor_id'] ?? 0);
        if ($vendorId > 0) {
            $availableCredits = $this->credits->listAvailableCreditsForVendor(
                $companyId,
                $vendorId,
                (string) ($invoice['currency'] ?? 'INR')
            );
        }

        return array(
            'success' => true,
            'invoice_id' => $invoiceId,
            'invoice_number' => (string) ($invoice['invoice_number'] ?? ''),
            'vendor_id' => $vendorId,
            'vendor_name' => (string) ($invoice['vendor_name'] ?? ''),
            'currency' => (string) ($invoice['currency'] ?? 'INR'),
            'gross_amount' => $gross,
            'paid_amount' => $paid,
            'advance_adjusted' => $advance,
            'debit_note_adjusted' => $dn,
            'credit_note_adjusted' => $cn,
            'net_payable' => $netPayable,
            'balance_due' => round((float) ($invoice['balance_due'] ?? $netPayable), 2),
            'available_credits' => $availableCredits,
            'applied_allocations' => $this->allocations->listForInvoice($companyId, $invoiceId, FinanceVendorCreditAllocationModel::STATUS_APPLIED),
            'rule' => 'Invoice stays at gross. Bank payment should equal net_payable after credit allocations.',
        );
    }

    public function listCredits(int $companyId, array $filters = array()): array
    {
        return array('success' => true, 'items' => $this->credits->listCredits($companyId, $filters));
    }

    public function getCredit(int $companyId, int $creditId): array
    {
        $credit = $this->credits->findForCompany($companyId, $creditId);
        if (empty($credit['id'])) {
            return array('success' => false, 'message' => 'Vendor credit not found.');
        }
        $credit['balance_amount'] = round((float) $credit['total_amount'] - (float) $credit['allocated_amount'], 2);
        return array(
            'success' => true,
            'credit' => $credit,
            'allocations' => $this->allocations->listForCredit($companyId, $creditId),
        );
    }

    // ------------------------------------------------------------------
    // internals
    // ------------------------------------------------------------------

    protected function shouldSkipAllocationGl(int $companyId, array $credit): array
    {
        $sourceRefundId = (int) ($credit['source_refund_id'] ?? 0);
        if ($sourceRefundId <= 0) {
            return array('skip' => false);
        }

        $refund = $this->refunds->findForCompany($companyId, $sourceRefundId);
        if (empty($refund['recognition_voucher_id'])) {
            return array('skip' => false);
        }

        return array(
            'skip' => true,
            'voucher_id' => (int) $refund['recognition_voucher_id'],
            'voucher_no' => (string) ($refund['recognition_voucher_no'] ?? ''),
            'reason' => 'Recognition voucher already covers AP effect; allocation is open-item only.',
        );
    }

    protected function postCreditAvailabilityVoucher(int $companyId, int $userId, array $credit): array
    {
        // Availability is a status change on an already-recognized entitlement.
        // No additional GL movement is required when recognition already posted.
        // We still stamp an idempotent reference so retries stay stable.
        $amount = round((float) ($credit['total_amount'] ?? 0), 2);
        if ($amount <= 0) {
            return array('success' => true, 'skipped' => true);
        }

        $sourceRefundId = (int) ($credit['source_refund_id'] ?? 0);
        if ($sourceRefundId > 0) {
            $refund = $this->refunds->findForCompany($companyId, $sourceRefundId);
            if (!empty($refund['recognition_voucher_id'])) {
                return array(
                    'success' => true,
                    'skipped' => true,
                    'voucher_id' => (int) $refund['recognition_voucher_id'],
                    'voucher_no' => (string) ($refund['recognition_voucher_no'] ?? ''),
                    'ledger_resolution' => json_decode((string) ($refund['ledger_resolution_json'] ?? ''), true) ?: array(),
                    'message' => 'Recognition voucher already covers this credit lifecycle.',
                );
            }
        }

        return array('success' => true, 'skipped' => true);
    }

    protected function lockInvoice(int $companyId, int $invoiceId): array
    {
        $row = $this->db->query(
            'SELECT * FROM finance_ap_purchase_invoices WHERE company_id = ? AND id = ? FOR UPDATE',
            array($companyId, $invoiceId)
        )->getRowArray();
        return is_array($row) ? $row : array();
    }

    protected function invoiceOutstanding(array $invoice): float
    {
        $gross = round((float) ($invoice['total_amount'] ?? 0), 2);
        $paid = round((float) ($invoice['paid_amount'] ?? 0), 2);
        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($invoice['debit_note_adjusted'] ?? 0), 2);
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0), 2);
        return round(max(0, $gross - $paid - $advance - $dn - $cn), 2);
    }

    /**
     * Adjust credit_note_adjusted and recompute balance_due. Never changes total_amount.
     * $delta may be negative for reversals.
     */
    protected function applyCreditToInvoiceBalance(int $companyId, array $invoice, float $delta, int $userId): void
    {
        $invoiceId = (int) $invoice['id'];
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0) + $delta, 2);
        if ($cn < 0) {
            $cn = 0.0;
        }
        $gross = round((float) ($invoice['total_amount'] ?? 0), 2);
        $paid = round((float) ($invoice['paid_amount'] ?? 0), 2);
        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($invoice['debit_note_adjusted'] ?? 0), 2);
        $balance = round(max(0, $gross - $paid - $advance - $dn - $cn), 2);
        $status = $balance <= 0.009 ? 'Paid' : ($paid > 0 || $cn > 0 || $advance > 0 || $dn > 0 ? 'Partially Paid' : (string) ($invoice['invoice_status'] ?? 'Open'));

        $update = array(
            'credit_note_adjusted' => $cn,
            'balance_due' => $balance,
            'invoice_status' => $status,
            'payment_status' => $status,
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $fields = $this->db->getFieldNames('finance_ap_purchase_invoices');
        $filtered = array();
        foreach ($update as $k => $v) {
            if (in_array($k, $fields, true)) {
                $filtered[$k] = $v;
            }
        }
        $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId)
            ->where('id', $invoiceId)
            ->update($filtered);
    }

    protected function findVoucherByReference(int $companyId, string $referenceNo): array
    {
        if ($referenceNo === '' || !$this->db->tableExists('finance_vouchers')) {
            return array();
        }
        $row = $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('reference_no', $referenceNo)
            ->whereIn('status', array('posted', 'draft', 'approved'))
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    protected function assertMakerChecker(int $companyId, int $userId, array $credit, string $action): void
    {
        $mode = strtolower($this->postingControl->getPostingMode($companyId));
        $sodOn = in_array($mode, array('approval first', 'approval_first', 'draft then approve', 'draft_then_approve'), true);
        if (!$sodOn || $userId <= 0) {
            return;
        }
        $createdBy = (int) ($credit['created_by'] ?? 0);
        $approvedBy = (int) ($credit['approved_by'] ?? 0);

        if ($action === 'approve' && $createdBy > 0 && $createdBy === $userId) {
            throw new \RuntimeException('Segregation of duties: the user who created this vendor credit cannot also approve it.');
        }
        if (in_array($action, array('allocate', 'reverse'), true) && $approvedBy > 0 && $approvedBy === $userId) {
            throw new \RuntimeException('Segregation of duties: the user who approved this vendor credit cannot also ' . $action . ' it.');
        }
    }

    protected function publishCallback(string $requestKey, int $companyId, int $userId, array $credit): void
    {
        try {
            $this->callbacks->publish($requestKey, array_merge($credit, array(
                'company_id' => $companyId,
                'brand_id' => $companyId,
                'user_id' => $userId,
                'financial_status' => (string) ($credit['financial_status'] ?? $credit['status'] ?? ''),
                'credit_id' => (int) ($credit['id'] ?? $credit['credit_id'] ?? 0),
                'credit_no' => (string) ($credit['credit_no'] ?? ''),
                'reference_type' => (string) ($credit['reference_type'] ?? 'finance_vendor_credit'),
                'reference_id' => (int) ($credit['reference_id'] ?? $credit['id'] ?? 0),
                'refund_id' => (int) ($credit['source_refund_id'] ?? $credit['refund_id'] ?? 0),
            )));
        } catch (\Throwable $e) {
            log_message('error', 'Finance vendor credit MIR publish failed: ' . $e->getMessage());
        }
    }
}
