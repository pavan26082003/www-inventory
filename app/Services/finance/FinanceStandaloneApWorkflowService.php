<?php

namespace App\Services\finance;

use App\Models\finance\FinanceAccountsPayableModel;
use App\Models\finance\FinanceVouchersModel;
use Config\Finance_Database;
use RuntimeException;

/**
 * Standalone Accounts Payable workflow (section 9).
 * Manual vendor bills without Procurement / PO / GRN / ERP request.
 * PHP 7.4.33 compatible.
 */
class FinanceStandaloneApWorkflowService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceAccountsPayableModel */
    protected $apModel;

    /** @var FinanceVouchersModel */
    protected $vouchers;

    /** @var AccountingEngine */
    protected $engine;

    public function __construct(
        $db = null,
        FinanceAccountsPayableModel $apModel = null,
        FinanceVouchersModel $vouchers = null,
        AccountingEngine $engine = null
    ) {
        $this->db = $db ?: Finance_Database::ci();
        $this->apModel = $apModel ?: new FinanceAccountsPayableModel();
        $this->vouchers = $vouchers ?: new FinanceVouchersModel();
        $this->engine = $engine ?: new AccountingEngine($this->db);
        $this->ensureApStandaloneColumns();
    }

    public function ensureApStandaloneColumns()
    {
        static $done = false;
        if ($done || !$this->db->tableExists('finance_ap_purchase_invoices')) {
            return;
        }
        $done = true;

        $cols = array(
            'payment_terms' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `payment_terms` VARCHAR(120) NULL DEFAULT NULL AFTER `due_date`",
            'expense_ledger_id' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `expense_ledger_id` INT UNSIGNED NULL DEFAULT NULL AFTER `vendor_id`",
            'expense_ledger_name' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `expense_ledger_name` VARCHAR(180) NULL DEFAULT NULL AFTER `expense_ledger_id`",
            'tds_percent' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `tds_percent` DECIMAL(9,4) NOT NULL DEFAULT 0 AFTER `tax_amount`",
            'tds_amount' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `tds_amount` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `tds_percent`",
            'tds_section' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `tds_section` VARCHAR(40) NULL DEFAULT NULL AFTER `tds_amount`",
            'advance_adjusted' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `advance_adjusted` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `paid_amount`",
            'debit_note_adjusted' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `debit_note_adjusted` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `advance_adjusted`",
            'attachment_name' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `attachment_name` VARCHAR(255) NULL DEFAULT NULL AFTER `notes`",
            'attachment_path' => "ALTER TABLE `finance_ap_purchase_invoices` ADD COLUMN `attachment_path` VARCHAR(500) NULL DEFAULT NULL AFTER `attachment_name`",
        );

        foreach ($cols as $col => $sql) {
            try {
                if (!$this->db->fieldExists($col, 'finance_ap_purchase_invoices')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Non-fatal.
            }
        }

        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
    }

    public function saveVendorBill($companyId, array $payload, $userId = 0)
    {
        $this->ensureApStandaloneColumns();
        $companyId = (int) $companyId;
        $userId = (int) $userId;

        $payload = $this->normalizeBillPayload($companyId, $payload);
        $payload['source_type'] = 'manual';
        $payload['source_module'] = isset($payload['source_module']) && trim((string) $payload['source_module']) !== ''
            ? trim((string) $payload['source_module'])
            : 'finance';
        // PO / ERP / GRN remain optional — blank is allowed.
        if (!isset($payload['po_reference'])) {
            $payload['po_reference'] = '';
        }
        if (empty($payload['approval_status'])) {
            $payload['approval_status'] = 'Draft';
        }
        if (empty($payload['invoice_status'])) {
            $payload['invoice_status'] = 'Draft';
        }

        $result = $this->apModel->saveRecord($companyId, $userId, 'invoices', $payload);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to save vendor bill.'));
        }

        $billId = (int) (($result['row']['id'] ?? 0));
        if ($billId <= 0 && !empty($result['row']['raw']['id'])) {
            $billId = (int) $result['row']['raw']['id'];
        }
        $this->reconcileBillTotals($companyId, $billId, $userId);
        $bill = $this->loadBill($companyId, $billId);
        if (!$bill) {
            throw new RuntimeException('Vendor bill saved but could not be reloaded.');
        }

        $uiRow = is_array($result['row'] ?? null) ? $result['row'] : array('id' => $billId);
        $uiRow['raw'] = $bill;
        $uiRow['id'] = $billId;

        return array(
            'bill' => $bill,
            'row' => $uiRow,
            'source_type' => 'manual',
            'source_module' => 'finance',
            'requires_procurement' => false,
            'message' => (string) ($result['message'] ?? 'Vendor bill saved.'),
        );
    }

    public function getVendorBill($companyId, $id)
    {
        $row = $this->loadBill((int) $companyId, (int) $id);
        if (!$row) {
            throw new RuntimeException('Vendor bill not found.');
        }
        return $row;
    }

    public function listVendorBills($companyId, array $filters = array())
    {
        $filters['tab'] = 'invoices';
        $data = $this->apModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        $data['requires_procurement'] = false;
        return $data;
    }

    public function validateVendorBill($companyId, $id)
    {
        $bill = $this->loadBill((int) $companyId, (int) $id);
        if (!$bill) {
            throw new RuntimeException('Vendor bill not found.');
        }

        $errors = array();
        if (trim((string) ($bill['vendor_name'] ?? '')) === '' && (int) ($bill['vendor_id'] ?? 0) <= 0) {
            $errors['vendor'] = 'Vendor is required.';
        }
        if (trim((string) ($bill['invoice_number'] ?? '')) === '') {
            $errors['invoice_number'] = 'Invoice number is required.';
        }
        if (trim((string) ($bill['invoice_date'] ?? '')) === '') {
            $errors['invoice_date'] = 'Invoice date is required.';
        }
        $total = round((float) ($bill['total_amount'] ?? 0), 2);
        if ($total <= 0) {
            $errors['total_amount'] = 'Bill total must be greater than zero.';
        }
        $subtotal = round((float) ($bill['subtotal_amount'] ?? 0), 2);
        $tax = round((float) ($bill['tax_amount'] ?? 0), 2);
        $tds = round((float) ($bill['tds_amount'] ?? 0), 2);
        $expected = round(max(0, $subtotal + $tax - $tds), 2);
        if ($subtotal > 0 && abs($expected - $total) > 0.05) {
            $errors['totals'] = 'Total must equal subtotal + tax − TDS (API recalculated).';
        }
        $paid = round((float) ($bill['paid_amount'] ?? 0), 2);
        $advance = round((float) ($bill['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($bill['debit_note_adjusted'] ?? 0), 2);
        $balance = round((float) ($bill['balance_due'] ?? 0), 2);
        $expectedBal = round(max(0, $total - $paid - $advance - $dn), 2);
        if (abs($expectedBal - $balance) > 0.05) {
            $errors['balance_due'] = 'Balance due does not match total − paid − adjustments.';
        }
        $expenseId = (int) ($bill['expense_ledger_id'] ?? 0);
        if ($expenseId > 0 && !$this->isActiveLedger($companyId, $expenseId)) {
            $errors['expense_ledger'] = 'Expense / purchase ledger is inactive or missing.';
        }

        return array(
            'valid' => empty($errors),
            'bill_id' => (int) $id,
            'invoice_number' => (string) ($bill['invoice_number'] ?? ''),
            'errors' => $errors,
            'totals' => array(
                'subtotal' => $subtotal,
                'tax' => $tax,
                'tds' => $tds,
                'total' => $total,
                'paid' => $paid,
                'advance_adjusted' => $advance,
                'debit_note_adjusted' => $dn,
                'balance_due' => $balance,
            ),
            'requires_procurement' => false,
        );
    }

    /**
     * Approve bill (when required), create purchase voucher, post payable via unified engine.
     */
    public function approveAndPostVendorBill($companyId, $id, $userId = 0, $postImmediately = true)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $userId = (int) $userId;

        $validation = $this->validateVendorBill($companyId, $id);
        if (empty($validation['valid'])) {
            throw new RuntimeException('Vendor bill validation failed. ' . implode(' ', array_values($validation['errors'])));
        }

        $bill = $this->loadBill($companyId, $id);
        if (!empty($bill['source_voucher_id'])) {
            throw new RuntimeException('This bill already has a purchase voucher (#' . $bill['source_voucher_id'] . '). Duplicate posting is blocked.');
        }

        $accounts = $this->resolveBillAccounts($companyId, $bill);
        $subtotal = round((float) ($bill['subtotal_amount'] ?? 0), 2);
        $tax = round((float) ($bill['tax_amount'] ?? 0), 2);
        $tds = round((float) ($bill['tds_amount'] ?? 0), 2);
        $netPayable = round((float) ($bill['total_amount'] ?? 0), 2);
        if ($subtotal <= 0 && $netPayable > 0) {
            $subtotal = round(max(0, $netPayable - $tax + $tds), 2);
        }
        if ($netPayable <= 0) {
            $netPayable = round(max(0, $subtotal + $tax - $tds), 2);
        }

        $voucherPayload = array(
            'company_id' => $companyId,
            'branch_id' => isset($bill['branch_id']) ? $bill['branch_id'] : null,
            'voucher_type' => 'purchase',
            'voucher_date' => (string) ($bill['invoice_date'] ?? date('Y-m-d')),
            'party_name' => (string) ($bill['vendor_name'] ?? ''),
            'party_id' => (int) ($bill['vendor_id'] ?? 0) ?: null,
            'reference_no' => (string) ($bill['invoice_number'] ?? ''),
            'payment_mode' => 'Credit / Payable',
            'narration' => 'Standalone AP bill ' . (string) ($bill['invoice_number'] ?? '') . ' — ' . (string) ($bill['vendor_name'] ?? ''),
            'status' => 'draft',
            'source_type' => 'manual',
            'source_module' => 'accounts-payable',
            'source_id' => $id,
            'created_by' => $userId,
            'updated_by' => $userId,
            'lines' => $this->buildPurchaseVoucherLines($accounts, $subtotal, $tax, $tds, $netPayable, (string) ($bill['tds_section'] ?? '')),
        );

        $voucher = $this->vouchers->saveVoucher($voucherPayload);
        $voucherId = (int) ($voucher['id'] ?? 0);
        if ($voucherId <= 0) {
            throw new RuntimeException('Purchase voucher could not be created.');
        }

        $postResult = null;
        $posted = false;
        $requiresApproval = false;
        if ($postImmediately) {
            $postGate = $this->postDraftRespectingApproval($companyId, $voucherId, $userId);
            $requiresApproval = !empty($postGate['requires_approval']);
            if (empty($postGate['success'])) {
                throw new RuntimeException((string) ($postGate['message'] ?? 'Purchase voucher posting failed.'));
            }
            if (!empty($postGate['posted'])) {
                $posted = true;
                $postResult = $postGate;
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->update($this->filterExisting('finance_ap_purchase_invoices', array(
                'approval_status' => $posted ? 'Approved' : ($requiresApproval ? 'Pending' : 'Draft'),
                'invoice_status' => $posted ? 'Open' : ($requiresApproval ? 'Pending Approval' : 'Draft'),
                'source_voucher_id' => $voucherId,
                'source_voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => $now,
            )));

        $this->upsertPayableRegister($companyId, $this->loadBill($companyId, $id), $userId);

        return array(
            'bill' => $this->loadBill($companyId, $id),
            'purchase_voucher' => $postImmediately && isset($postResult['voucher']) ? $postResult['voucher'] : $voucher,
            'posting_summary' => isset($postResult['posting_summary']) ? $postResult['posting_summary'] : null,
            'posted' => $posted,
            'requires_approval' => $requiresApproval,
            'requires_procurement' => false,
        );
    }

    /**
     * Full or partial vendor payment → payment voucher → update outstanding.
     * Optional credit_allocations: [{credit_id, amount}] applied atomically before bank payment.
     */
    public function createVendorPayment($companyId, array $payload, $userId = 0, $postImmediately = false)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $amount = isset($payload['amount']) ? round((float) $payload['amount'], 2) : null;
        $creditAllocations = isset($payload['credit_allocations']) && is_array($payload['credit_allocations'])
            ? $payload['credit_allocations']
            : array();
        $allocationResults = array();

        $invoiceRef = trim((string) ($payload['invoice_reference'] ?? ($payload['invoice_number'] ?? '')));
        $bill = null;
        if ($invoiceRef !== '') {
            $bill = $this->findBillByInvoiceNumber($companyId, $invoiceRef);
        }
        if (!$bill && !empty($payload['bill_id'])) {
            $bill = $this->loadBill($companyId, (int) $payload['bill_id']);
        }

        if ($bill && !empty($creditAllocations)) {
            $creditService = new FinanceVendorCreditService($this->db);
            $idemPrefix = trim((string) ($payload['idempotency_key'] ?? ''));
            if ($idemPrefix === '') {
                $idemPrefix = 'ap-pay:' . $companyId . ':inv:' . (int) $bill['id'] . ':' . date('YmdHis');
            }
            $batch = $creditService->allocateBatch($companyId, $userId, (int) $bill['id'], $creditAllocations, array(
                'idempotency_prefix' => $idemPrefix,
            ));
            if (empty($batch['success'])) {
                throw new RuntimeException((string) ($batch['message'] ?? 'Vendor credit allocation failed.'));
            }
            $allocationResults = isset($batch['allocations']) && is_array($batch['allocations']) ? $batch['allocations'] : array();
            $bill = $this->loadBill($companyId, (int) $bill['id']);
        }

        if ($amount === null || !empty($payload['auto_amount_after_credits'])) {
            $amount = $bill ? round((float) ($bill['balance_due'] ?? 0), 2) : 0.0;
        }

        if ($amount <= 0) {
            if (!$bill || empty($creditAllocations)) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }

            return array(
                'payment' => null,
                'bill' => $bill,
                'credit_allocations' => $allocationResults,
                'payment_voucher' => null,
                'posting_summary' => null,
                'payment_kind' => 'credit_only',
                'requires_procurement' => false,
            );
        }

        if ($bill) {
            $balance = round((float) ($bill['balance_due'] ?? 0), 2);
            if ($amount > $balance + 0.01) {
                throw new RuntimeException('Payment amount exceeds bill balance due (' . $balance . ').');
            }
            if (empty($payload['vendor_name'])) {
                $payload['vendor_name'] = $bill['vendor_name'];
            }
            if (empty($payload['vendor_id'])) {
                $payload['vendor_id'] = $bill['vendor_id'];
            }
            if ($invoiceRef === '') {
                $payload['invoice_reference'] = $bill['invoice_number'];
                $invoiceRef = (string) $bill['invoice_number'];
            }
        }

        $payload['payment_status'] = 'Pending';
        $payload['approval_status'] = isset($payload['approval_status']) ? $payload['approval_status'] : 'Pending';
        $payload['source_type'] = 'manual';
        $payload['source_module'] = 'finance';
        if (empty($payload['payment_date'])) {
            $payload['payment_date'] = date('Y-m-d');
        }

        $saved = $this->apModel->saveRecord($companyId, $userId, 'payments', $payload);
        if (empty($saved['success'])) {
            throw new RuntimeException((string) ($saved['message'] ?? 'Unable to save vendor payment.'));
        }
        $payment = $saved['row'];
        $paymentId = (int) ($payment['id'] ?? 0);

        $accounts = $this->resolvePaymentAccounts($companyId, $payload, $bill);
        $voucherPayload = array(
            'company_id' => $companyId,
            'branch_id' => isset($payload['branch_id']) ? $payload['branch_id'] : null,
            'voucher_type' => 'payment',
            'voucher_date' => (string) ($payload['payment_date'] ?? date('Y-m-d')),
            'party_name' => (string) ($payload['vendor_name'] ?? ''),
            'reference_no' => $invoiceRef !== '' ? $invoiceRef : (string) ($payment['payment_number'] ?? ''),
            'payment_mode' => (string) ($payload['payment_method'] ?? 'Bank Transfer'),
            'bank_reference' => (string) ($payload['reference_number'] ?? ($payload['bank_reference'] ?? '')),
            'narration' => 'Standalone AP payment ' . (string) ($payment['payment_number'] ?? '') . ($invoiceRef !== '' ? ' for ' . $invoiceRef : ''),
            'status' => 'draft',
            'source_type' => 'manual',
            'source_module' => 'accounts-payable',
            'source_id' => $paymentId,
            'debit_account_id' => $accounts['payable']['id'],
            'debit_account_name' => $accounts['payable']['name'],
            'credit_account_id' => $accounts['bank']['id'],
            'credit_account_name' => $accounts['bank']['name'],
            'amount' => $amount,
            'created_by' => $userId,
            'updated_by' => $userId,
        );

        $voucher = $this->vouchers->saveVoucher($voucherPayload);
        $voucherId = (int) ($voucher['id'] ?? 0);
        $postResult = null;
        $posted = false;
        $requiresApproval = false;
        $control = new FinancePostingControlService($this->db);
        $shouldTryPost = $postImmediately || !empty($payload['from_banking_confirm']);
        if ($shouldTryPost && $voucherId > 0) {
            if (!empty($payload['from_banking_confirm']) && $control->requiresApproval($companyId)) {
                $postResult = $this->engine->postExistingVoucher($companyId, $voucherId, $userId, array(
                    'from_banking_confirm' => true,
                    'approval_bypass' => true,
                ));
            } else {
                $postResult = $this->postDraftRespectingApproval($companyId, $voucherId, $userId);
            }
            if (empty($postResult['success'])) {
                throw new RuntimeException((string) ($postResult['message'] ?? 'Payment voucher posting failed.'));
            }
            $posted = !empty($postResult['posted']) || (!empty($postResult['voucher']) && strtolower((string) ($postResult['voucher']['status'] ?? '')) === 'posted');
            $requiresApproval = !empty($postResult['requires_approval']);
        }

        $payStatus = $posted ? 'Paid' : 'Pending';
        $this->db->table('finance_ap_vendor_payments')
            ->where('id', $paymentId)
            ->where('company_id', $companyId)
            ->update($this->filterExisting('finance_ap_vendor_payments', array(
                'source_voucher_id' => $voucherId,
                'source_voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
                'payment_status' => $payStatus,
                'approval_status' => $posted ? 'Approved' : 'Pending',
                'updated_at' => date('Y-m-d H:i:s'),
            )));

        if ($bill && $posted) {
            $this->refreshBillPaidFromPostedPayments($companyId, (int) $bill['id'], $userId);
        }

        return array(
            'payment' => $this->loadPayment($companyId, $paymentId),
            'bill' => $bill ? $this->loadBill($companyId, (int) $bill['id']) : null,
            'credit_allocations' => $allocationResults,
            'payment_voucher' => $postImmediately && isset($postResult['voucher']) ? $postResult['voucher'] : $voucher,
            'posting_summary' => isset($postResult['posting_summary']) ? $postResult['posting_summary'] : null,
            'payment_kind' => ($bill && $amount + 0.01 >= round((float) ($bill['balance_due'] ?? 0), 2)) ? 'full' : 'partial',
            'requires_procurement' => false,
        );
    }

    /**
     * Plan / settle an AP invoice.
     * Default is plan-only (maker path). Explicit allow_direct_post=true is required
     * for legacy immediate posting — Banking confirmation remains authoritative for Paid.
     *
     * Prefer FinanceProcurementPaymentService payment batches for bill-wise settlement.
     */
    public function settleInvoicePayment($companyId, $invoiceId, array $payload, $userId = 0, $postImmediately = false)
    {
        $companyId = (int) $companyId;
        $invoiceId = (int) $invoiceId;
        $userId = (int) $userId;
        if ($invoiceId <= 0) {
            throw new RuntimeException('invoice_id is required.');
        }

        // Block unsafe immediate settle unless explicitly allowed (legacy).
        $allowDirect = !empty($payload['allow_direct_post']) || !empty($payload['direct_post']);
        if ($postImmediately && !$allowDirect) {
            $postImmediately = false;
        }
        if (!$postImmediately) {
            $payload['plan_payment_only'] = 1;
        }

        $bill = $this->loadBill($companyId, $invoiceId);
        if (!$bill) {
            throw new RuntimeException('Vendor bill not found.');
        }

        $creditService = new FinanceVendorCreditService($this->db);
        $net = $creditService->calculateNetPayment($companyId, $invoiceId);
        if (empty($net['success'])) {
            throw new RuntimeException((string) ($net['message'] ?? 'Unable to calculate net payment.'));
        }

        $allocations = isset($payload['credit_allocations']) && is_array($payload['credit_allocations'])
            ? $payload['credit_allocations']
            : array();

        if (!empty($payload['auto_apply_credits']) && empty($allocations)) {
            $remaining = round((float) ($net['net_payable'] ?? 0), 2);
            foreach ((array) ($net['available_credits'] ?? array()) as $creditRow) {
                if ($remaining <= 0) {
                    break;
                }
                $creditBalance = round((float) ($creditRow['balance_amount'] ?? 0), 2);
                if ($creditBalance <= 0) {
                    continue;
                }
                $apply = round(min($remaining, $creditBalance), 2);
                if ($apply <= 0) {
                    continue;
                }
                $allocations[] = array(
                    'credit_id' => (int) ($creditRow['id'] ?? 0),
                    'amount' => $apply,
                );
                $remaining = round($remaining - $apply, 2);
            }
        }

        $payload['bill_id'] = $invoiceId;
        $payload['invoice_reference'] = (string) ($bill['invoice_number'] ?? '');
        $payload['credit_allocations'] = $allocations;
        if (!isset($payload['amount']) || $payload['amount'] === '' || !empty($payload['auto_amount_after_credits'])) {
            $payload['auto_amount_after_credits'] = true;
        }

        // Preferred path: bill-wise payment batch (maker) — balances stay unchanged until Banking Paid.
        if (!$postImmediately && empty($payload['force_legacy_settle'])) {
            try {
                $batchSvc = new FinanceApPaymentRunService();
                $cash = isset($payload['amount']) ? (float) $payload['amount'] : (float) ($net['net_payable'] ?? 0);
                $creditSum = 0.0;
                foreach ($allocations as $a) {
                    $creditSum += (float) ($a['amount'] ?? 0);
                }
                $batch = $batchSvc->createBatch($companyId, $userId, array(
                    'finance_party_id' => (int) ($bill['party_id'] ?? ($bill['vendor_id'] ?? 0)),
                    'party_id' => (int) ($bill['party_id'] ?? ($bill['vendor_id'] ?? 0)),
                    'vendor_id' => (int) ($bill['vendor_id'] ?? ($bill['party_id'] ?? 0)),
                    'vendor_name' => (string) ($bill['vendor_name'] ?? ''),
                    'procurement_vendor_id' => (int) ($payload['procurement_vendor_id'] ?? 0) ?: null,
                    'currency_code' => (string) ($payload['currency'] ?? ($bill['currency_code'] ?? 'INR')),
                    'proposed_payment_date' => (string) ($payload['payment_date'] ?? date('Y-m-d')),
                    'payment_method' => (string) ($payload['payment_method'] ?? 'Bank Transfer'),
                    'bank_ledger_id' => !empty($payload['bank_ledger_id']) ? (int) $payload['bank_ledger_id'] : null,
                    'idempotency_key' => (string) ($payload['idempotency_key'] ?? ('plan-' . $companyId . '-' . $invoiceId . '-' . substr(sha1(json_encode($allocations)), 0, 8))),
                    'correlation_id' => (string) ($payload['correlation_id'] ?? ''),
                    'remarks' => (string) ($payload['remarks'] ?? 'Plan payment from AP invoice'),
                    'allocations' => array(array(
                        'invoice_id' => $invoiceId,
                        'invoice_number' => (string) ($bill['invoice_number'] ?? ''),
                        'po_id' => !empty($payload['po_id']) ? (int) $payload['po_id'] : null,
                        'po_schedule_line_id' => !empty($payload['po_schedule_line_id']) ? (int) $payload['po_schedule_line_id'] : null,
                        'cash_allocation' => $cash,
                        'advance_allocation' => (float) ($payload['advance_allocation'] ?? 0),
                        'credit_allocation' => $creditSum,
                        'debit_note_allocation' => (float) ($payload['debit_note_allocation'] ?? 0),
                        'tds_allocation' => (float) ($payload['tds_allocation'] ?? 0),
                        'retention_allocation' => (float) ($payload['retention_allocation'] ?? 0),
                    )),
                ));
                $batch['net_payment_before'] = $net;
                $batch['mode'] = 'plan_payment';
                $batch['message'] = 'Payment proposal created. Submit → Approve → Banking confirm before invoice is marked paid.';
                return $batch;
            } catch (\Throwable $e) {
                log_message('warning', 'AP plan payment batch fallback: ' . $e->getMessage());
                // Fall through to legacy draft path if batch tables unavailable.
            }
        }

        $result = $this->createVendorPayment($companyId, $payload, $userId, $postImmediately);
        $result['net_payment_before'] = $net;
        $result['mode'] = $postImmediately ? 'legacy_direct' : 'legacy_draft';
        return $result;
    }

    public function adjustVendorBill($companyId, $id, array $payload, $userId = 0)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $bill = $this->loadBill($companyId, $id);
        if (!$bill) {
            throw new RuntimeException('Vendor bill not found.');
        }

        $type = strtolower(trim((string) ($payload['adjustment_type'] ?? '')));
        $amount = round((float) ($payload['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new RuntimeException('Adjustment amount must be greater than zero.');
        }
        if (!in_array($type, array('advance', 'debit_note'), true)) {
            throw new RuntimeException('adjustment_type must be advance or debit_note.');
        }

        $balance = round((float) ($bill['balance_due'] ?? 0), 2);
        if ($amount > $balance + 0.01) {
            throw new RuntimeException('Adjustment exceeds balance due.');
        }

        $advance = round((float) ($bill['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($bill['debit_note_adjusted'] ?? 0), 2);
        if ($type === 'advance') {
            $advance += $amount;
        } else {
            $dn += $amount;
        }

        $total = round((float) ($bill['total_amount'] ?? 0), 2);
        $paid = round((float) ($bill['paid_amount'] ?? 0), 2);
        $newBalance = round(max(0, $total - $paid - $advance - $dn), 2);
        $status = $newBalance <= 0 ? 'Paid' : (($paid > 0 || $advance > 0 || $dn > 0) ? 'Partially Paid' : (string) ($bill['invoice_status'] ?? 'Open'));

        $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->update($this->filterExisting('finance_ap_purchase_invoices', array(
                'advance_adjusted' => $advance,
                'debit_note_adjusted' => $dn,
                'balance_due' => $newBalance,
                'invoice_status' => $status,
                'updated_by' => $userId > 0 ? (int) $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
                'notes' => trim((string) ($bill['notes'] ?? '') . ' | ' . strtoupper($type) . ' adjusted ' . $amount),
            )));

        $updated = $this->loadBill($companyId, $id);
        $this->upsertPayableRegister($companyId, $updated, $userId);

        return array(
            'bill' => $updated,
            'adjustment_type' => $type,
            'amount' => $amount,
            'requires_procurement' => false,
        );
    }

    public function vendorOutstanding($companyId, array $filters = array())
    {
        $filters['tab'] = 'payable';
        $data = $this->apModel->getPageData((int) $companyId, $filters);
        $rows = array();
        foreach ((isset($data['rows']) ? $data['rows'] : array()) as $row) {
            $rows[] = $this->flattenApUiRow($row);
        }
        return array(
            'report_type' => 'vendor_outstanding',
            'rows' => $rows,
            'kpis' => isset($data['kpis']) ? $data['kpis'] : array(),
            'source_type' => 'manual',
        );
    }

    public function paymentHistory($companyId, array $filters = array())
    {
        $filters['tab'] = 'payments';
        $data = $this->apModel->getPageData((int) $companyId, $filters);
        $rows = array();
        foreach ((isset($data['rows']) ? $data['rows'] : array()) as $row) {
            $rows[] = $this->flattenApUiRow($row);
        }
        return array(
            'report_type' => 'ap_payment_history',
            'rows' => $rows,
            'source_type' => 'manual',
        );
    }

    protected function normalizeBillPayload($companyId, array $payload)
    {
        $vendorId = (int) ($payload['vendor_id'] ?? 0);
        if ($vendorId > 0 && $this->db->tableExists('finance_parties')) {
            $party = $this->db->table('finance_parties')
                ->where('company_id', (int) $companyId)
                ->where('id', $vendorId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if ($party) {
                if (empty($payload['vendor_name'])) {
                    $payload['vendor_name'] = (string) ($party['party_name'] ?? '');
                }
                if (empty($payload['payment_terms']) && !empty($party['payment_terms'])) {
                    $payload['payment_terms'] = (string) $party['payment_terms'];
                }
                if (empty($payload['due_date']) && !empty($payload['invoice_date']) && !empty($party['credit_days'])) {
                    $days = (int) $party['credit_days'];
                    $payload['due_date'] = date('Y-m-d', strtotime((string) $payload['invoice_date'] . ' +' . $days . ' days'));
                }
            }
        }

        if (empty($payload['due_date']) && !empty($payload['invoice_date'])) {
            $days = 0;
            if (!empty($payload['credit_days'])) {
                $days = (int) $payload['credit_days'];
            } elseif (!empty($payload['payment_terms']) && preg_match('/(\d+)/', (string) $payload['payment_terms'], $m)) {
                $days = (int) $m[1];
            }
            if ($days > 0) {
                $payload['due_date'] = date('Y-m-d', strtotime((string) $payload['invoice_date'] . ' +' . $days . ' days'));
            }
        }

        $subtotal = round((float) ($payload['subtotal_amount'] ?? 0), 2);
        $tax = round((float) ($payload['tax_amount'] ?? 0), 2);
        $tdsPercent = round((float) ($payload['tds_percent'] ?? 0), 4);
        $tds = round((float) ($payload['tds_amount'] ?? 0), 2);
        if ($tds <= 0 && $tdsPercent > 0 && $subtotal > 0) {
            $tds = round(($subtotal * $tdsPercent) / 100, 2);
            $payload['tds_amount'] = $tds;
        }
        $payload['total_amount'] = round(max(0, $subtotal + $tax - $tds), 2);

        $paid = round((float) ($payload['paid_amount'] ?? 0), 2);
        $advance = round((float) ($payload['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($payload['debit_note_adjusted'] ?? 0), 2);
        $cn = round((float) ($payload['credit_note_adjusted'] ?? 0), 2);
        $total = round((float) $payload['total_amount'], 2);
        // Invoice gross (total_amount) is never reduced by vendor credits.
        $payload['balance_due'] = round(max(0, $total - $paid - $advance - $dn - $cn), 2);

        if (!empty($payload['expense_ledger_id'])) {
            $ledger = $this->loadLedger((int) $companyId, (int) $payload['expense_ledger_id']);
            if ($ledger) {
                $payload['expense_ledger_name'] = (string) ($ledger['account_name'] ?? '');
            }
        }

        return $payload;
    }

    protected function resolveBillAccounts($companyId, array $bill)
    {
        $expenseId = (int) ($bill['expense_ledger_id'] ?? 0);
        $expense = $expenseId > 0 ? $this->loadLedger($companyId, $expenseId) : null;
        if (!$expense) {
            $expense = $this->findLedgerByNames($companyId, array('Purchase Accounts', 'Purchases', 'Cost of Goods Sold', 'Expenses'), array('expense', 'asset'));
        }
        if (!$expense) {
            throw new RuntimeException('Expense / purchase ledger is required. Set expense_ledger_id on the bill or create a Purchases ledger.');
        }

        $payable = null;
        $vendorId = (int) ($bill['vendor_id'] ?? 0);
        if ($vendorId > 0 && $this->db->tableExists('finance_parties') && $this->db->fieldExists('payable_ledger_id', 'finance_parties')) {
            $party = $this->db->table('finance_parties')->where('id', $vendorId)->where('company_id', $companyId)->get()->getRowArray();
            if (!empty($party['payable_ledger_id'])) {
                $payable = $this->loadLedger($companyId, (int) $party['payable_ledger_id']);
            }
        }
        if (!$payable) {
            $payable = $this->findLedgerByNames($companyId, array('Accounts Payable', 'Sundry Creditors', 'Creditors'), array('liability'));
        }
        if (!$payable) {
            throw new RuntimeException('Accounts Payable control ledger not found.');
        }

        $tds = $this->findLedgerByCodesOrNames($companyId, array('TDSPAY'), array('TDS Payable'));
        $inputGst = $this->findLedgerByNames($companyId, array('Input GST', 'GST Input', 'Input CGST', 'GST Receivable'), array());
        if (!$inputGst) {
            $inputGst = $this->findLedgerByCodesOrNames($companyId, array('GSTIN', 'IGSTIN'), array('Input GST', 'GST Input'));
        }

        return array(
            'expense' => array('id' => (int) $expense['id'], 'name' => (string) $expense['account_name']),
            'payable' => array('id' => (int) $payable['id'], 'name' => (string) $payable['account_name']),
            'tds' => $tds ? array('id' => (int) $tds['id'], 'name' => (string) $tds['account_name']) : array('id' => 0, 'name' => ''),
            'input_gst' => $inputGst ? array('id' => (int) $inputGst['id'], 'name' => (string) $inputGst['account_name']) : array('id' => 0, 'name' => ''),
        );
    }

    protected function resolvePaymentAccounts($companyId, array $payload, $bill)
    {
        $payable = null;
        $vendorId = (int) ($payload['vendor_id'] ?? ($bill['vendor_id'] ?? 0));
        if ($vendorId > 0 && $this->db->tableExists('finance_parties') && $this->db->fieldExists('payable_ledger_id', 'finance_parties')) {
            $party = $this->db->table('finance_parties')->where('id', $vendorId)->where('company_id', $companyId)->get()->getRowArray();
            if (!empty($party['payable_ledger_id'])) {
                $payable = $this->loadLedger($companyId, (int) $party['payable_ledger_id']);
            }
        }
        if (!$payable) {
            $payable = $this->findLedgerByNames($companyId, array('Accounts Payable', 'Sundry Creditors', 'Creditors'), array('liability'));
        }
        if (!$payable) {
            throw new RuntimeException('Accounts Payable ledger not found for payment.');
        }

        $bankId = (int) ($payload['bank_ledger_id'] ?? ($payload['cash_ledger_id'] ?? 0));
        $bank = $bankId > 0 ? $this->loadLedger($companyId, $bankId) : null;
        if (!$bank && !empty($payload['bank_account'])) {
            $bank = $this->findLedgerByNames($companyId, array((string) $payload['bank_account']), array('asset'));
        }
        if (!$bank) {
            $mode = strtolower((string) ($payload['payment_method'] ?? ''));
            if ($mode === 'cash') {
                $bank = $this->findLedgerByNames($companyId, array('Cash in Hand', 'Cash'), array('asset'));
            } else {
                $bank = $this->findLedgerByRole($companyId, 'bank');
                if (!$bank) {
                    $bank = $this->findLedgerByNames($companyId, array('Bank Accounts', 'HDFC', 'Bank'), array('asset'));
                }
            }
        }
        if (!$bank) {
            throw new RuntimeException('Bank / cash ledger is required for payment. Pass bank_ledger_id.');
        }

        return array(
            'payable' => array('id' => (int) $payable['id'], 'name' => (string) $payable['account_name']),
            'bank' => array('id' => (int) $bank['id'], 'name' => (string) $bank['account_name']),
        );
    }

    protected function applyPaymentToBill($companyId, $billId, $amount, $userId)
    {
        $bill = $this->loadBill($companyId, $billId);
        if (!$bill) {
            return;
        }
        $paid = round((float) ($bill['paid_amount'] ?? 0) + $amount, 2);
        $total = round((float) ($bill['total_amount'] ?? 0), 2);
        $advance = round((float) ($bill['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($bill['debit_note_adjusted'] ?? 0), 2);
        $cn = round((float) ($bill['credit_note_adjusted'] ?? 0), 2);
        $balance = round(max(0, $total - $paid - $advance - $dn - $cn), 2);
        $status = $balance <= 0 ? 'Paid' : 'Partially Paid';

        $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId)
            ->where('id', $billId)
            ->update($this->filterExisting('finance_ap_purchase_invoices', array(
                'paid_amount' => $paid,
                'balance_due' => $balance,
                'invoice_status' => $status,
                'payment_status' => $status,
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            )));

        $this->upsertPayableRegister($companyId, $this->loadBill($companyId, $billId), $userId);
    }

    protected function upsertPayableRegister($companyId, array $bill, $userId)
    {
        if (!$this->db->tableExists('finance_ap_payables') || empty($bill)) {
            return;
        }

        $invoiceNo = (string) ($bill['invoice_number'] ?? '');
        if ($invoiceNo === '') {
            return;
        }

        $due = (string) ($bill['due_date'] ?? '');
        $dueDays = 0;
        if ($due !== '' && strtotime($due) !== false) {
            $dueDays = (int) floor((strtotime($due) - strtotime(date('Y-m-d'))) / 86400);
        }
        $aging = $this->agingLabel($dueDays);
        $balance = round((float) ($bill['balance_due'] ?? 0), 2);
        $paid = round((float) ($bill['paid_amount'] ?? 0), 2);
        $status = $balance <= 0 ? 'Paid' : ($dueDays < 0 ? 'Overdue' : ($paid > 0 ? 'Partially Paid' : 'Open'));

        $data = array(
            'company_id' => $companyId,
            'branch_id' => isset($bill['branch_id']) ? $bill['branch_id'] : null,
            'invoice_number' => $invoiceNo,
            'vendor_id' => isset($bill['vendor_id']) ? $bill['vendor_id'] : null,
            'vendor_name' => (string) ($bill['vendor_name'] ?? ''),
            'invoice_date' => isset($bill['invoice_date']) ? $bill['invoice_date'] : null,
            'due_date' => $due !== '' ? $due : null,
            'currency' => (string) ($bill['currency'] ?? 'INR'),
            'subtotal_amount' => (float) ($bill['subtotal_amount'] ?? 0),
            'tax_amount' => (float) ($bill['tax_amount'] ?? 0),
            'total_amount' => (float) ($bill['total_amount'] ?? 0),
            'paid_amount' => $paid,
            'balance_due' => $balance,
            'due_days' => $dueDays,
            'aging_bucket' => $aging,
            'approval_status' => (string) ($bill['approval_status'] ?? 'Approved'),
            'invoice_status' => (string) ($bill['invoice_status'] ?? 'Open'),
            'priority' => (string) ($bill['priority'] ?? 'Normal'),
            'payable_status' => $status,
            'source_module' => 'finance',
            'source_type' => 'manual',
            'source_id' => (int) ($bill['id'] ?? 0),
            'source_voucher_id' => isset($bill['source_voucher_id']) ? $bill['source_voucher_id'] : null,
            'source_voucher_no' => isset($bill['source_voucher_no']) ? $bill['source_voucher_no'] : null,
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
            'deleted_at' => null,
        );

        $existing = $this->db->table('finance_ap_payables')
            ->where('company_id', $companyId)
            ->where('invoice_number', $invoiceNo)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing) {
            $this->db->table('finance_ap_payables')->where('id', (int) $existing['id'])->update($this->filterExisting('finance_ap_payables', $data));
        } else {
            $data['created_by'] = $userId > 0 ? $userId : null;
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('finance_ap_payables')->insert($this->filterExisting('finance_ap_payables', $data));
        }
    }

    protected function agingLabel($dueDays)
    {
        if ($dueDays >= 0) {
            return 'Current';
        }
        $overdue = abs((int) $dueDays);
        if ($overdue <= 30) {
            return '1-30';
        }
        if ($overdue <= 60) {
            return '31-60';
        }
        if ($overdue <= 90) {
            return '61-90';
        }
        return '90+';
    }

    protected function reconcileBillTotals($companyId, $billId, $userId = 0)
    {
        $bill = $this->loadBill((int) $companyId, (int) $billId);
        if (!$bill) {
            return;
        }

        $subtotal = round((float) ($bill['subtotal_amount'] ?? 0), 2);
        $tax = round((float) ($bill['tax_amount'] ?? 0), 2);
        $tds = round((float) ($bill['tds_amount'] ?? 0), 2);
        $tdsPercent = round((float) ($bill['tds_percent'] ?? 0), 4);
        if ($tds <= 0 && $tdsPercent > 0 && $subtotal > 0) {
            $tds = round(($subtotal * $tdsPercent) / 100, 2);
        }
        $total = round(max(0, $subtotal + $tax - $tds), 2);
        $paid = round((float) ($bill['paid_amount'] ?? 0), 2);
        $advance = round((float) ($bill['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($bill['debit_note_adjusted'] ?? 0), 2);
        $balance = round(max(0, $total - $paid - $advance - $dn), 2);

        $dueDate = (string) ($bill['due_date'] ?? '');
        if ($dueDate === '' && !empty($bill['invoice_date'])) {
            $days = 0;
            if (!empty($bill['payment_terms']) && preg_match('/(\d+)/', (string) $bill['payment_terms'], $m)) {
                $days = (int) $m[1];
            }
            if ($days > 0) {
                $dueDate = date('Y-m-d', strtotime((string) $bill['invoice_date'] . ' +' . $days . ' days'));
            }
        }

        $patch = array(
            'tds_amount' => $tds,
            'total_amount' => $total,
            'balance_due' => $balance,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($dueDate !== '') {
            $patch['due_date'] = $dueDate;
        }
        if ($userId > 0) {
            $patch['updated_by'] = (int) $userId;
        }

        $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $billId)
            ->update($this->filterExisting('finance_ap_purchase_invoices', $patch));
    }

    protected function flattenApUiRow($row)
    {
        if (!is_array($row)) {
            return array();
        }
        if (!empty($row['raw']) && is_array($row['raw'])) {
            $flat = $row['raw'];
            $flat['id'] = (int) ($row['id'] ?? ($flat['id'] ?? 0));
            return $flat;
        }
        return $row;
    }

    protected function loadBill($companyId, $id)
    {
        if (!$this->db->tableExists('finance_ap_purchase_invoices') || $id <= 0) {
            return null;
        }
        return $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
    }

    protected function loadPayment($companyId, $id)
    {
        return $this->db->table('finance_ap_vendor_payments')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
    }

    protected function findBillByInvoiceNumber($companyId, $invoiceNumber)
    {
        return $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', (int) $companyId)
            ->where('invoice_number', (string) $invoiceNumber)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
    }

    protected function loadLedger($companyId, $id)
    {
        if (!$this->db->tableExists('finance_gl_accounts') || $id <= 0) {
            return null;
        }
        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }
        return $builder->get()->getRowArray();
    }

    protected function isActiveLedger($companyId, $id)
    {
        $row = $this->loadLedger($companyId, $id);
        if (!$row) {
            return false;
        }
        return !isset($row['status']) || strtolower((string) $row['status']) === 'active';
    }

    protected function findLedgerByNames($companyId, array $names, array $types = array())
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return null;
        }
        foreach ($names as $name) {
            $builder = $this->db->table('finance_gl_accounts')
                ->where('company_id', (int) $companyId)
                ->groupStart()
                ->where('account_name', $name)
                ->orLike('account_name', $name)
                ->groupEnd();
            if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
                $builder->where('deleted_at', null);
            }
            if ($this->db->fieldExists('status', 'finance_gl_accounts')) {
                $builder->where('status', 'active');
            }
            if (!empty($types)) {
                $builder->whereIn('account_type', $types);
            }
            $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }
        return null;
    }

    protected function findLedgerByCodesOrNames($companyId, array $codes, array $names)
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return null;
        }
        $builder = $this->db->table('finance_gl_accounts')->where('company_id', (int) $companyId);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }
        $builder->groupStart();
        if (!empty($codes)) {
            $builder->whereIn('account_code', $codes);
        }
        if (!empty($names)) {
            if (!empty($codes)) {
                $builder->orWhereIn('account_name', $names);
            } else {
                $builder->whereIn('account_name', $names);
            }
        }
        $builder->groupEnd();
        return $builder->orderBy('id', 'ASC')->get()->getRowArray();
    }

    protected function findLedgerByRole($companyId, $role)
    {
        if (!$this->db->tableExists('finance_gl_accounts') || !$this->db->fieldExists('ledger_role', 'finance_gl_accounts')) {
            return null;
        }
        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', (int) $companyId)
            ->where('ledger_role', $role);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }
        if ($this->db->fieldExists('status', 'finance_gl_accounts')) {
            $builder->where('status', 'active');
        }
        return $builder->orderBy('id', 'ASC')->get()->getRowArray();
    }

    protected function filterExisting($table, array $data)
    {
        if (!$this->db->tableExists($table)) {
            return $data;
        }
        $fields = $this->db->getFieldNames($table);
        $out = array();
        foreach ($data as $k => $v) {
            if (in_array($k, $fields, true)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    /**
     * Purchase ₹1,00,000 + ₹18,000 GST:
     * Dr Purchase/Expense 1,00,000 / Dr Input GST 18,000 / Cr Vendor 1,18,000.
     */
    protected function buildPurchaseVoucherLines(array $accounts, $subtotal, $tax, $tds, $netPayable, $tdsSection = '')
    {
        $subtotal = round((float) $subtotal, 2);
        $tax = round((float) $tax, 2);
        $tds = round((float) $tds, 2);
        $netPayable = round((float) $netPayable, 2);
        if ($subtotal <= 0) {
            $subtotal = round(max(0, $netPayable - $tax + $tds), 2);
        }
        if ($netPayable <= 0) {
            $netPayable = round(max(0, $subtotal + $tax - $tds), 2);
        }
        if ($subtotal <= 0 && $netPayable <= 0) {
            throw new RuntimeException('Purchase voucher amount must be greater than zero.');
        }

        $lines = array(
            array(
                'account_id' => $accounts['expense']['id'],
                'account_name' => $accounts['expense']['name'],
                'debit' => $subtotal,
                'credit' => 0,
                'description' => 'Purchase / expense (exclusive of GST)',
            ),
        );
        if ($tax > 0.009) {
            if (empty($accounts['input_gst']['id'])) {
                throw new RuntimeException('Input GST ledger is required when tax_amount > 0. Create an Input GST / GST Input ledger.');
            }
            $lines[] = array(
                'account_id' => $accounts['input_gst']['id'],
                'account_name' => $accounts['input_gst']['name'],
                'debit' => $tax,
                'credit' => 0,
                'description' => 'Input GST',
            );
        }
        if ($tds > 0.009) {
            if (empty($accounts['tds']['id'])) {
                throw new RuntimeException('TDS Payable ledger is required when TDS amount > 0.');
            }
            $lines[] = array(
                'account_id' => $accounts['tds']['id'],
                'account_name' => $accounts['tds']['name'],
                'debit' => 0,
                'credit' => $tds,
                'description' => 'TDS ' . trim((string) $tdsSection),
            );
        }
        $lines[] = array(
            'account_id' => $accounts['payable']['id'],
            'account_name' => $accounts['payable']['name'],
            'debit' => 0,
            'credit' => $netPayable,
            'description' => 'Vendor payable',
        );

        return $lines;
    }

    /**
     * Direct posting: post now. Approval-first: leave draft for Draft → Approved → Posted.
     */
    protected function postDraftRespectingApproval($companyId, $voucherId, $userId)
    {
        $control = new FinancePostingControlService($this->db);
        if ($control->requiresApproval((int) $companyId)) {
            return array(
                'success' => true,
                'posted' => false,
                'requires_approval' => true,
                'message' => 'Approval-first posting mode: voucher left as draft. Approve, then post to the General Ledger.',
            );
        }

        $postResult = $this->engine->postExistingVoucher($companyId, $voucherId, $userId, array());
        if (!is_array($postResult)) {
            $postResult = array();
        }
        if (!empty($postResult['success'])) {
            $postResult['posted'] = true;
            $postResult['requires_approval'] = false;
        }

        return $postResult;
    }

    /**
     * Recompute bill paid_amount from posted payment vouchers only (never increment).
     */
    protected function refreshBillPaidFromPostedPayments($companyId, $billId, $userId)
    {
        $bill = $this->loadBill($companyId, $billId);
        if (!$bill) {
            return;
        }

        $invoiceNo = (string) ($bill['invoice_number'] ?? '');
        $paid = 0.0;
        if ($invoiceNo !== '' && $this->db->tableExists('finance_ap_vendor_payments')) {
            $builder = $this->db->table('finance_ap_vendor_payments')
                ->select('amount, source_voucher_id')
                ->where('company_id', (int) $companyId)
                ->where('invoice_reference', $invoiceNo);
            if ($this->db->fieldExists('deleted_at', 'finance_ap_vendor_payments')) {
                $builder->where('deleted_at', null);
            }
            $payments = $builder->get()->getResultArray();
            $seenVouchers = array();
            foreach ($payments as $pay) {
                $vid = (int) ($pay['source_voucher_id'] ?? 0);
                if ($vid <= 0 || isset($seenVouchers[$vid]) || !$this->isPostedVoucher($companyId, $vid)) {
                    continue;
                }
                $seenVouchers[$vid] = true;
                $paid = round($paid + (float) ($pay['amount'] ?? 0), 2);
            }
        }

        $total = round((float) ($bill['total_amount'] ?? 0), 2);
        $advance = round((float) ($bill['advance_adjusted'] ?? 0), 2);
        $dn = round((float) ($bill['debit_note_adjusted'] ?? 0), 2);
        $cn = round((float) ($bill['credit_note_adjusted'] ?? 0), 2);
        $balance = round(max(0, $total - $paid - $advance - $dn - $cn), 2);
        $status = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partially Paid' : (string) ($bill['invoice_status'] ?? 'Open'));

        $this->db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId)
            ->where('id', $billId)
            ->update($this->filterExisting('finance_ap_purchase_invoices', array(
                'paid_amount' => $paid,
                'balance_due' => $balance,
                'invoice_status' => $status,
                'payment_status' => $status,
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            )));

        $this->upsertPayableRegister($companyId, $this->loadBill($companyId, $billId), $userId);
    }

    protected function isPostedVoucher($companyId, $voucherId)
    {
        if ($voucherId <= 0 || !$this->db->tableExists('finance_vouchers')) {
            return false;
        }
        $voucher = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $voucherId)
            ->get()
            ->getRowArray();

        return is_array($voucher) && strtolower((string) ($voucher['status'] ?? '')) === 'posted';
    }
}
