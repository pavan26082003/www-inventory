<?php

namespace App\Services\finance;

use App\Models\finance\FinanceAccountsReceivableModel;
use App\Models\finance\FinanceVouchersModel;
use Config\Finance_Database;
use RuntimeException;

/**
 * Standalone Accounts Receivable workflow.
 * Manual customer bills/invoices without Sales Order / ERP required.
 * PHP 7.4.33 compatible.
 */
class FinanceStandaloneArWorkflowService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceAccountsReceivableModel */
    protected $arModel;

    /** @var FinanceVouchersModel */
    protected $vouchers;

    /** @var AccountingEngine */
    protected $engine;

    public function __construct(
        $db = null,
        FinanceAccountsReceivableModel $arModel = null,
        FinanceVouchersModel $vouchers = null,
        AccountingEngine $engine = null
    ) {
        $this->db = $db ?: Finance_Database::ci();
        $this->arModel = $arModel ?: new FinanceAccountsReceivableModel();
        $this->vouchers = $vouchers ?: new FinanceVouchersModel();
        $this->engine = $engine ?: new AccountingEngine($this->db);
        $this->ensureArStandaloneColumns();
    }

    public function ensureArStandaloneColumns()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if ($this->db->tableExists('finance_ar_invoices')) {
            $cols = array(
                'payment_terms' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `payment_terms` VARCHAR(120) NULL DEFAULT NULL",
                'income_ledger_id' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `income_ledger_id` INT UNSIGNED NULL DEFAULT NULL",
                'income_ledger_name' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `income_ledger_name` VARCHAR(180) NULL DEFAULT NULL",
                'tds_percent' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `tds_percent` DECIMAL(9,4) NOT NULL DEFAULT 0",
                'tds_amount' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `tds_amount` DECIMAL(15,2) NOT NULL DEFAULT 0",
                'tds_section' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `tds_section` VARCHAR(40) NULL DEFAULT NULL",
                'advance_adjusted' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `advance_adjusted` DECIMAL(15,2) NOT NULL DEFAULT 0",
                'credit_note_adjusted' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `credit_note_adjusted` DECIMAL(15,2) NOT NULL DEFAULT 0",
                'attachment_name' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `attachment_name` VARCHAR(255) NULL DEFAULT NULL",
                'attachment_path' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `attachment_path` VARCHAR(500) NULL DEFAULT NULL",
                'source_type' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `source_type` VARCHAR(40) NULL DEFAULT NULL",
                'source_module' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `source_module` VARCHAR(40) NULL DEFAULT NULL",
                'source_voucher_id' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `source_voucher_id` INT UNSIGNED NULL DEFAULT NULL",
                'source_voucher_no' => "ALTER TABLE `finance_ar_invoices` ADD COLUMN `source_voucher_no` VARCHAR(80) NULL DEFAULT NULL",
            );
            foreach ($cols as $col => $sql) {
                try {
                    if (!$this->db->fieldExists($col, 'finance_ar_invoices')) {
                        $this->db->query($sql);
                    }
                } catch (\Throwable $e) {
                    // Non-fatal.
                }
            }
        }

        if ($this->db->tableExists('finance_ar_customer_receipts')) {
            $receiptCols = array(
                'invoice_reference' => "ALTER TABLE `finance_ar_customer_receipts` ADD COLUMN `invoice_reference` VARCHAR(80) NULL DEFAULT NULL",
                'source_type' => "ALTER TABLE `finance_ar_customer_receipts` ADD COLUMN `source_type` VARCHAR(40) NULL DEFAULT NULL",
                'source_module' => "ALTER TABLE `finance_ar_customer_receipts` ADD COLUMN `source_module` VARCHAR(40) NULL DEFAULT NULL",
                'source_voucher_id' => "ALTER TABLE `finance_ar_customer_receipts` ADD COLUMN `source_voucher_id` INT UNSIGNED NULL DEFAULT NULL",
                'source_voucher_no' => "ALTER TABLE `finance_ar_customer_receipts` ADD COLUMN `source_voucher_no` VARCHAR(80) NULL DEFAULT NULL",
            );
            foreach ($receiptCols as $col => $sql) {
                try {
                    if (!$this->db->fieldExists($col, 'finance_ar_customer_receipts')) {
                        $this->db->query($sql);
                    }
                } catch (\Throwable $e) {
                    // Non-fatal.
                }
            }
        }

        if ($this->db->tableExists('finance_ar_receivables')) {
            $recvCols = array(
                'source_type' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `source_type` VARCHAR(40) NULL DEFAULT NULL",
                'source_module' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `source_module` VARCHAR(40) NULL DEFAULT NULL",
                'source_id' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `source_id` INT UNSIGNED NULL DEFAULT NULL",
                'source_voucher_id' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `source_voucher_id` INT UNSIGNED NULL DEFAULT NULL",
                'source_voucher_no' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `source_voucher_no` VARCHAR(80) NULL DEFAULT NULL",
                'invoice_date' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `invoice_date` DATE NULL DEFAULT NULL",
                'subtotal_amount' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `subtotal_amount` DECIMAL(15,2) NOT NULL DEFAULT 0",
                'tax_amount' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0",
                'approval_status' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `approval_status` VARCHAR(40) NULL DEFAULT NULL",
                'invoice_status' => "ALTER TABLE `finance_ar_receivables` ADD COLUMN `invoice_status` VARCHAR(40) NULL DEFAULT NULL",
            );
            foreach ($recvCols as $col => $sql) {
                try {
                    if (!$this->db->fieldExists($col, 'finance_ar_receivables')) {
                        $this->db->query($sql);
                    }
                } catch (\Throwable $e) {
                    // Non-fatal.
                }
            }
        }

        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
    }

    public function saveCustomerInvoice($companyId, array $payload, $userId = 0)
    {
        $this->ensureArStandaloneColumns();
        $companyId = (int) $companyId;
        $userId = (int) $userId;

        $payload = $this->normalizeInvoicePayload($companyId, $payload);
        $payload['source_type'] = 'manual';
        $payload['source_module'] = isset($payload['source_module']) && trim((string) $payload['source_module']) !== ''
            ? trim((string) $payload['source_module'])
            : 'finance';
        // SO / ERP remain optional — blank is allowed.
        if (!isset($payload['so_reference'])) {
            $payload['so_reference'] = '';
        }
        if (empty($payload['approval_status'])) {
            $payload['approval_status'] = 'Draft';
        }
        if (empty($payload['invoice_status'])) {
            $payload['invoice_status'] = 'Draft';
        }

        $result = $this->arModel->saveRecord($companyId, $userId, 'invoices', $payload);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to save customer invoice.'));
        }

        $invoiceId = (int) (($result['row']['id'] ?? 0));
        if ($invoiceId <= 0 && !empty($result['row']['raw']['id'])) {
            $invoiceId = (int) $result['row']['raw']['id'];
        }
        $this->reconcileInvoiceTotals($companyId, $invoiceId, $userId);
        $invoice = $this->loadInvoice($companyId, $invoiceId);
        if (!$invoice) {
            throw new RuntimeException('Customer invoice saved but could not be reloaded.');
        }

        $uiRow = is_array($result['row'] ?? null) ? $result['row'] : array('id' => $invoiceId);
        $uiRow['raw'] = $invoice;
        $uiRow['id'] = $invoiceId;

        return array(
            'invoice' => $invoice,
            'row' => $uiRow,
            'source_type' => 'manual',
            'source_module' => 'finance',
            'requires_sales_order' => false,
            'message' => (string) ($result['message'] ?? 'Customer invoice saved.'),
        );
    }

    public function getCustomerInvoice($companyId, $id)
    {
        $row = $this->loadInvoice((int) $companyId, (int) $id);
        if (!$row) {
            throw new RuntimeException('Customer invoice not found.');
        }
        return $row;
    }

    public function listCustomerInvoices($companyId, array $filters = array())
    {
        $filters['tab'] = 'invoices';
        $data = $this->arModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        $data['requires_sales_order'] = false;
        return $data;
    }

    public function validateCustomerInvoice($companyId, $id)
    {
        $invoice = $this->loadInvoice((int) $companyId, (int) $id);
        if (!$invoice) {
            throw new RuntimeException('Customer invoice not found.');
        }

        $errors = array();
        if (trim((string) ($invoice['customer_name'] ?? '')) === '' && (int) ($invoice['customer_id'] ?? 0) <= 0) {
            $errors['customer'] = 'Customer is required.';
        }
        if (trim((string) ($invoice['invoice_number'] ?? '')) === '') {
            $errors['invoice_number'] = 'Invoice number is required.';
        }
        if (trim((string) ($invoice['invoice_date'] ?? '')) === '') {
            $errors['invoice_date'] = 'Invoice date is required.';
        }
        $total = round((float) ($invoice['total_amount'] ?? 0), 2);
        if ($total <= 0) {
            $errors['total_amount'] = 'Invoice total must be greater than zero.';
        }
        $subtotal = round((float) ($invoice['subtotal_amount'] ?? 0), 2);
        $tax = round((float) ($invoice['tax_amount'] ?? 0), 2);
        $tds = round((float) ($invoice['tds_amount'] ?? 0), 2);
        $expected = round(max(0, $subtotal + $tax - $tds), 2);
        if ($subtotal > 0 && abs($expected - $total) > 0.05) {
            $errors['totals'] = 'Total must equal subtotal + tax − TDS (API recalculated).';
        }
        $received = round((float) ($invoice['received_amount'] ?? 0), 2);
        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0), 2);
        $balance = round((float) ($invoice['balance_due'] ?? 0), 2);
        $expectedBal = round(max(0, $total - $received - $advance - $cn), 2);
        if (abs($expectedBal - $balance) > 0.05) {
            $errors['balance_due'] = 'Balance due does not match total − received − adjustments.';
        }
        $incomeId = (int) ($invoice['income_ledger_id'] ?? 0);
        if ($incomeId > 0 && !$this->isActiveLedger($companyId, $incomeId)) {
            $errors['income_ledger'] = 'Income / sales ledger is inactive or missing.';
        }

        return array(
            'valid' => empty($errors),
            'invoice_id' => (int) $id,
            'invoice_number' => (string) ($invoice['invoice_number'] ?? ''),
            'errors' => $errors,
            'totals' => array(
                'subtotal' => $subtotal,
                'tax' => $tax,
                'tds' => $tds,
                'total' => $total,
                'received' => $received,
                'advance_adjusted' => $advance,
                'credit_note_adjusted' => $cn,
                'balance_due' => $balance,
            ),
            'requires_sales_order' => false,
        );
    }

    /**
     * Approve invoice (when required), create sales voucher, post receivable via unified engine.
     */
    public function approveAndPostCustomerInvoice($companyId, $id, $userId = 0, $postImmediately = true)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $userId = (int) $userId;

        $validation = $this->validateCustomerInvoice($companyId, $id);
        if (empty($validation['valid'])) {
            throw new RuntimeException('Customer invoice validation failed. ' . implode(' ', array_values($validation['errors'])));
        }

        $invoice = $this->loadInvoice($companyId, $id);
        if (!empty($invoice['source_voucher_id'])) {
            throw new RuntimeException('This invoice already has a sales voucher (#' . $invoice['source_voucher_id'] . '). Duplicate posting is blocked.');
        }

        $accounts = $this->resolveInvoiceAccounts($companyId, $invoice);
        $subtotal = round((float) ($invoice['subtotal_amount'] ?? 0), 2);
        $tax = round((float) ($invoice['tax_amount'] ?? 0), 2);
        $tds = round((float) ($invoice['tds_amount'] ?? 0), 2);
        $netReceivable = round((float) ($invoice['total_amount'] ?? 0), 2);
        if ($subtotal <= 0 && $netReceivable > 0) {
            $subtotal = round(max(0, $netReceivable - $tax + $tds), 2);
        }
        if ($netReceivable <= 0) {
            $netReceivable = round(max(0, $subtotal + $tax - $tds), 2);
        }

        $voucherPayload = array(
            'company_id' => $companyId,
            'branch_id' => isset($invoice['branch_id']) ? $invoice['branch_id'] : null,
            'voucher_type' => 'sales',
            'voucher_date' => (string) ($invoice['invoice_date'] ?? date('Y-m-d')),
            'party_name' => (string) ($invoice['customer_name'] ?? ''),
            'party_id' => (int) ($invoice['customer_id'] ?? 0) ?: null,
            'reference_no' => (string) ($invoice['invoice_number'] ?? ''),
            'payment_mode' => 'Credit / Receivable',
            'narration' => 'Standalone AR invoice ' . (string) ($invoice['invoice_number'] ?? '') . ' — ' . (string) ($invoice['customer_name'] ?? ''),
            'status' => 'draft',
            'source_type' => 'manual',
            'source_module' => 'accounts-receivable',
            'source_id' => $id,
            'created_by' => $userId,
            'updated_by' => $userId,
            'lines' => $this->buildSalesVoucherLines($accounts, $subtotal, $tax, $tds, $netReceivable, (string) ($invoice['tds_section'] ?? '')),
        );

        $voucher = $this->vouchers->saveVoucher($voucherPayload);
        $voucherId = (int) ($voucher['id'] ?? 0);
        if ($voucherId <= 0) {
            throw new RuntimeException('Sales voucher could not be created.');
        }

        $postResult = null;
        $posted = false;
        $requiresApproval = false;
        if ($postImmediately) {
            $postGate = $this->postDraftRespectingApproval($companyId, $voucherId, $userId);
            $requiresApproval = !empty($postGate['requires_approval']);
            if (empty($postGate['success'])) {
                throw new RuntimeException((string) ($postGate['message'] ?? 'Sales voucher posting failed.'));
            }
            if (!empty($postGate['posted'])) {
                $posted = true;
                $postResult = $postGate;
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_ar_invoices')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->update($this->filterExisting('finance_ar_invoices', array(
                'approval_status' => $posted ? 'Approved' : ($requiresApproval ? 'Pending' : 'Draft'),
                'invoice_status' => $posted ? 'Open' : ($requiresApproval ? 'Pending Approval' : 'Draft'),
                'source_voucher_id' => $voucherId,
                'source_voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => $now,
            )));

        $this->upsertReceivableRegister($companyId, $this->loadInvoice($companyId, $id), $userId);

        return array(
            'invoice' => $this->loadInvoice($companyId, $id),
            'sales_voucher' => $postImmediately && isset($postResult['voucher']) ? $postResult['voucher'] : $voucher,
            'posting_summary' => isset($postResult['posting_summary']) ? $postResult['posting_summary'] : null,
            'posted' => $posted,
            'requires_approval' => $requiresApproval,
            'requires_sales_order' => false,
        );
    }

    /**
     * Full or partial customer receipt → receipt voucher → update outstanding.
     */
    public function createCustomerReceipt($companyId, array $payload, $userId = 0, $postImmediately = true)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $amount = round((float) ($payload['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new RuntimeException('Receipt amount must be greater than zero.');
        }

        $invoiceRef = trim((string) ($payload['invoice_reference'] ?? ($payload['invoice_number'] ?? '')));
        $invoice = null;
        if ($invoiceRef !== '') {
            $invoice = $this->findInvoiceByNumber($companyId, $invoiceRef);
        }
        if (!$invoice && !empty($payload['invoice_id'])) {
            $invoice = $this->loadInvoice($companyId, (int) $payload['invoice_id']);
        }
        if ($invoice) {
            $balance = round((float) ($invoice['balance_due'] ?? 0), 2);
            if ($amount > $balance + 0.01) {
                throw new RuntimeException('Receipt amount exceeds invoice balance due (' . $balance . ').');
            }
            if (empty($payload['customer_name'])) {
                $payload['customer_name'] = $invoice['customer_name'];
            }
            if (empty($payload['customer_id'])) {
                $payload['customer_id'] = $invoice['customer_id'];
            }
            if ($invoiceRef === '') {
                $payload['invoice_reference'] = $invoice['invoice_number'];
                $invoiceRef = (string) $invoice['invoice_number'];
            }
        }

        $payload['receipt_status'] = 'Pending';
        $payload['source_type'] = 'manual';
        $payload['source_module'] = 'finance';
        if (empty($payload['receipt_date'])) {
            $payload['receipt_date'] = date('Y-m-d');
        }
        if (empty($payload['receipt_method']) && !empty($payload['payment_method'])) {
            $payload['receipt_method'] = $payload['payment_method'];
        }
        if (empty($payload['reference_no']) && !empty($payload['bank_reference'])) {
            $payload['reference_no'] = $payload['bank_reference'];
        }

        $saved = $this->arModel->saveRecord($companyId, $userId, 'receipts', $payload);
        if (empty($saved['success'])) {
            throw new RuntimeException((string) ($saved['message'] ?? 'Unable to save customer receipt.'));
        }
        $receipt = $saved['row'];
        $receiptId = (int) ($receipt['id'] ?? 0);

        $accounts = $this->resolveReceiptAccounts($companyId, $payload, $invoice);
        $voucherPayload = array(
            'company_id' => $companyId,
            'branch_id' => isset($payload['branch_id']) ? $payload['branch_id'] : null,
            'voucher_type' => 'receipt',
            'voucher_date' => (string) ($payload['receipt_date'] ?? date('Y-m-d')),
            'party_name' => (string) ($payload['customer_name'] ?? ''),
            'reference_no' => $invoiceRef !== '' ? $invoiceRef : (string) ($receipt['receipt_number'] ?? ''),
            'payment_mode' => (string) ($payload['receipt_method'] ?? 'Bank Transfer'),
            'bank_reference' => (string) ($payload['reference_no'] ?? ($payload['bank_reference'] ?? '')),
            'narration' => 'Standalone AR receipt ' . (string) ($receipt['receipt_number'] ?? '') . ($invoiceRef !== '' ? ' for ' . $invoiceRef : ''),
            'status' => 'draft',
            'source_type' => 'manual',
            'source_module' => 'accounts-receivable',
            'source_id' => $receiptId,
            'debit_account_id' => $accounts['bank']['id'],
            'debit_account_name' => $accounts['bank']['name'],
            'credit_account_id' => $accounts['receivable']['id'],
            'credit_account_name' => $accounts['receivable']['name'],
            'amount' => $amount,
            'created_by' => $userId,
            'updated_by' => $userId,
        );

        $voucher = $this->vouchers->saveVoucher($voucherPayload);
        $voucherId = (int) ($voucher['id'] ?? 0);
        $postResult = null;
        $posted = false;
        $requiresApproval = false;
        if ($postImmediately && $voucherId > 0) {
            $postGate = $this->postDraftRespectingApproval($companyId, $voucherId, $userId);
            $requiresApproval = !empty($postGate['requires_approval']);
            if (empty($postGate['success'])) {
                throw new RuntimeException((string) ($postGate['message'] ?? 'Receipt voucher posting failed.'));
            }
            if (!empty($postGate['posted'])) {
                $posted = true;
                $postResult = $postGate;
            }
        }

        $this->db->table('finance_ar_customer_receipts')
            ->where('id', $receiptId)
            ->where('company_id', $companyId)
            ->update($this->filterExisting('finance_ar_customer_receipts', array(
                'invoice_reference' => $invoiceRef !== '' ? $invoiceRef : null,
                'source_voucher_id' => $voucherId,
                'source_voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
                'source_type' => 'manual',
                'source_module' => 'finance',
                'receipt_status' => $posted ? 'Received' : 'Pending',
                'updated_at' => date('Y-m-d H:i:s'),
            )));

        if ($invoice && $posted) {
            $this->refreshInvoiceReceivedFromPostedReceipts($companyId, (int) $invoice['id'], $userId);
        }

        return array(
            'receipt' => $this->loadReceipt($companyId, $receiptId),
            'invoice' => $invoice ? $this->loadInvoice($companyId, (int) $invoice['id']) : null,
            'receipt_voucher' => $postImmediately && isset($postResult['voucher']) ? $postResult['voucher'] : $voucher,
            'posting_summary' => isset($postResult['posting_summary']) ? $postResult['posting_summary'] : null,
            'receipt_kind' => ($invoice && $amount + 0.01 >= round((float) ($invoice['balance_due'] ?? 0), 2)) ? 'full' : 'partial',
            'requires_approval' => $requiresApproval,
            'posted' => $posted,
            'requires_sales_order' => false,
        );
    }

    public function adjustCustomerInvoice($companyId, $id, array $payload, $userId = 0)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $invoice = $this->loadInvoice($companyId, $id);
        if (!$invoice) {
            throw new RuntimeException('Customer invoice not found.');
        }

        $type = strtolower(trim((string) ($payload['adjustment_type'] ?? '')));
        $amount = round((float) ($payload['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new RuntimeException('Adjustment amount must be greater than zero.');
        }
        if (!in_array($type, array('advance', 'credit_note'), true)) {
            throw new RuntimeException('adjustment_type must be advance or credit_note.');
        }

        $balance = round((float) ($invoice['balance_due'] ?? 0), 2);
        if ($amount > $balance + 0.01) {
            throw new RuntimeException('Adjustment exceeds balance due.');
        }

        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0), 2);
        if ($type === 'advance') {
            $advance += $amount;
        } else {
            $cn += $amount;
        }

        $total = round((float) ($invoice['total_amount'] ?? 0), 2);
        $received = round((float) ($invoice['received_amount'] ?? 0), 2);
        $newBalance = round(max(0, $total - $received - $advance - $cn), 2);
        $status = $newBalance <= 0 ? 'Received' : (($received > 0 || $advance > 0 || $cn > 0) ? 'Partially Received' : (string) ($invoice['invoice_status'] ?? 'Open'));

        $this->db->table('finance_ar_invoices')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->update($this->filterExisting('finance_ar_invoices', array(
                'advance_adjusted' => $advance,
                'credit_note_adjusted' => $cn,
                'balance_due' => $newBalance,
                'invoice_status' => $status,
                'updated_by' => $userId > 0 ? (int) $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
                'notes' => trim((string) ($invoice['notes'] ?? '') . ' | ' . strtoupper($type) . ' adjusted ' . $amount),
            )));

        $updated = $this->loadInvoice($companyId, $id);
        $this->upsertReceivableRegister($companyId, $updated, $userId);

        return array(
            'invoice' => $updated,
            'adjustment_type' => $type,
            'amount' => $amount,
            'requires_sales_order' => false,
        );
    }

    public function customerOutstanding($companyId, array $filters = array())
    {
        $filters['tab'] = 'receivable';
        $data = $this->arModel->getPageData((int) $companyId, $filters);
        $rows = array();
        foreach ((isset($data['rows']) ? $data['rows'] : array()) as $row) {
            $rows[] = $this->flattenArUiRow($row);
        }
        return array(
            'report_type' => 'customer_outstanding',
            'rows' => $rows,
            'kpis' => isset($data['kpis']) ? $data['kpis'] : array(),
            'source_type' => 'manual',
        );
    }

    public function paymentHistory($companyId, array $filters = array())
    {
        $filters['tab'] = 'receipts';
        $data = $this->arModel->getPageData((int) $companyId, $filters);
        $rows = array();
        foreach ((isset($data['rows']) ? $data['rows'] : array()) as $row) {
            $rows[] = $this->flattenArUiRow($row);
        }
        return array(
            'report_type' => 'ar_receipt_history',
            'rows' => $rows,
            'source_type' => 'manual',
        );
    }

    protected function normalizeInvoicePayload($companyId, array $payload)
    {
        $customerId = (int) ($payload['customer_id'] ?? 0);
        if ($customerId > 0 && $this->db->tableExists('finance_parties')) {
            $party = $this->db->table('finance_parties')
                ->where('company_id', (int) $companyId)
                ->where('id', $customerId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if ($party) {
                if (empty($payload['customer_name'])) {
                    $payload['customer_name'] = (string) ($party['party_name'] ?? '');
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

        $received = round((float) ($payload['received_amount'] ?? 0), 2);
        $advance = round((float) ($payload['advance_adjusted'] ?? 0), 2);
        $cn = round((float) ($payload['credit_note_adjusted'] ?? 0), 2);
        $total = round((float) $payload['total_amount'], 2);
        $payload['balance_due'] = round(max(0, $total - $received - $advance - $cn), 2);

        if (!empty($payload['income_ledger_id'])) {
            $ledger = $this->loadLedger((int) $companyId, (int) $payload['income_ledger_id']);
            if ($ledger) {
                $payload['income_ledger_name'] = (string) ($ledger['account_name'] ?? '');
            }
        }

        return $payload;
    }

    protected function resolveInvoiceAccounts($companyId, array $invoice)
    {
        $incomeId = (int) ($invoice['income_ledger_id'] ?? 0);
        $income = $incomeId > 0 ? $this->loadLedger($companyId, $incomeId) : null;
        if (!$income) {
            $income = $this->findLedgerByNames($companyId, array('Sales Accounts', 'Sales', 'Income', 'Revenue'), array('income', 'revenue'));
        }
        if (!$income) {
            throw new RuntimeException('Income / sales ledger is required. Set income_ledger_id on the invoice or create a Sales ledger.');
        }

        $receivable = null;
        $customerId = (int) ($invoice['customer_id'] ?? 0);
        if ($customerId > 0 && $this->db->tableExists('finance_parties') && $this->db->fieldExists('receivable_ledger_id', 'finance_parties')) {
            $party = $this->db->table('finance_parties')->where('id', $customerId)->where('company_id', $companyId)->get()->getRowArray();
            if (!empty($party['receivable_ledger_id'])) {
                $receivable = $this->loadLedger($companyId, (int) $party['receivable_ledger_id']);
            }
        }
        if (!$receivable) {
            $receivable = $this->findLedgerByNames($companyId, array('Accounts Receivable', 'Sundry Debtors', 'Debtors'), array('asset'));
        }
        if (!$receivable) {
            throw new RuntimeException('Accounts Receivable control ledger not found.');
        }

        $tds = null;
        if ($this->db->fieldExists('tds_amount', 'finance_ar_invoices')) {
            $tds = $this->findLedgerByCodesOrNames($companyId, array('TDSREC', 'TDSA'), array('TDS Receivable', 'TDS on Receivables'));
        }
        $outputGst = $this->findLedgerByNames($companyId, array('Output GST', 'GST Output', 'Output CGST', 'GST Payable'), array());
        if (!$outputGst) {
            $outputGst = $this->findLedgerByCodesOrNames($companyId, array('GSTOUT', 'IGSTOUT'), array('Output GST', 'GST Output'));
        }

        return array(
            'income' => array('id' => (int) $income['id'], 'name' => (string) $income['account_name']),
            'receivable' => array('id' => (int) $receivable['id'], 'name' => (string) $receivable['account_name']),
            'tds' => $tds ? array('id' => (int) $tds['id'], 'name' => (string) $tds['account_name']) : array('id' => 0, 'name' => ''),
            'output_gst' => $outputGst ? array('id' => (int) $outputGst['id'], 'name' => (string) $outputGst['account_name']) : array('id' => 0, 'name' => ''),
        );
    }

    protected function resolveReceiptAccounts($companyId, array $payload, $invoice)
    {
        $receivable = null;
        $customerId = (int) ($payload['customer_id'] ?? ($invoice['customer_id'] ?? 0));
        if ($customerId > 0 && $this->db->tableExists('finance_parties') && $this->db->fieldExists('receivable_ledger_id', 'finance_parties')) {
            $party = $this->db->table('finance_parties')->where('id', $customerId)->where('company_id', $companyId)->get()->getRowArray();
            if (!empty($party['receivable_ledger_id'])) {
                $receivable = $this->loadLedger($companyId, (int) $party['receivable_ledger_id']);
            }
        }
        if (!$receivable) {
            $receivable = $this->findLedgerByNames($companyId, array('Accounts Receivable', 'Sundry Debtors', 'Debtors'), array('asset'));
        }
        if (!$receivable) {
            throw new RuntimeException('Accounts Receivable ledger not found for receipt.');
        }

        $bankId = (int) ($payload['bank_ledger_id'] ?? ($payload['cash_ledger_id'] ?? 0));
        $bank = $bankId > 0 ? $this->loadLedger($companyId, $bankId) : null;
        if (!$bank && !empty($payload['bank_account'])) {
            $bank = $this->findLedgerByNames($companyId, array((string) $payload['bank_account']), array('asset'));
        }
        if (!$bank) {
            $mode = strtolower((string) ($payload['receipt_method'] ?? ($payload['payment_method'] ?? '')));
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
            throw new RuntimeException('Bank / cash ledger is required for receipt. Pass bank_ledger_id.');
        }

        return array(
            'receivable' => array('id' => (int) $receivable['id'], 'name' => (string) $receivable['account_name']),
            'bank' => array('id' => (int) $bank['id'], 'name' => (string) $bank['account_name']),
        );
    }

    protected function applyReceiptToInvoice($companyId, $invoiceId, $amount, $userId)
    {
        $invoice = $this->loadInvoice($companyId, $invoiceId);
        if (!$invoice) {
            return;
        }
        $received = round((float) ($invoice['received_amount'] ?? 0) + $amount, 2);
        $total = round((float) ($invoice['total_amount'] ?? 0), 2);
        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0), 2);
        $balance = round(max(0, $total - $received - $advance - $cn), 2);
        $status = $balance <= 0 ? 'Received' : 'Partially Received';

        $this->db->table('finance_ar_invoices')
            ->where('company_id', $companyId)
            ->where('id', $invoiceId)
            ->update($this->filterExisting('finance_ar_invoices', array(
                'received_amount' => $received,
                'balance_due' => $balance,
                'invoice_status' => $status,
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            )));

        $this->upsertReceivableRegister($companyId, $this->loadInvoice($companyId, $invoiceId), $userId);
    }

    protected function upsertReceivableRegister($companyId, array $invoice, $userId)
    {
        if (!$this->db->tableExists('finance_ar_receivables') || empty($invoice)) {
            return;
        }

        $invoiceNo = (string) ($invoice['invoice_number'] ?? '');
        if ($invoiceNo === '') {
            return;
        }

        $due = (string) ($invoice['due_date'] ?? '');
        $dueDays = 0;
        if ($due !== '' && strtotime($due) !== false) {
            $dueDays = (int) floor((strtotime($due) - strtotime(date('Y-m-d'))) / 86400);
        }
        $aging = $this->agingLabel($dueDays);
        $balance = round((float) ($invoice['balance_due'] ?? 0), 2);
        $received = round((float) ($invoice['received_amount'] ?? 0), 2);
        $status = $balance <= 0 ? 'Received' : ($dueDays < 0 ? 'Overdue' : ($received > 0 ? 'Partially Received' : 'Open'));

        $data = array(
            'company_id' => $companyId,
            'branch_id' => isset($invoice['branch_id']) ? $invoice['branch_id'] : null,
            'invoice_no' => $invoiceNo,
            'customer_id' => isset($invoice['customer_id']) ? $invoice['customer_id'] : null,
            'customer_name' => (string) ($invoice['customer_name'] ?? ''),
            'invoice_date' => isset($invoice['invoice_date']) ? $invoice['invoice_date'] : null,
            'due_date' => $due !== '' ? $due : null,
            'currency_code' => (string) ($invoice['currency'] ?? ($invoice['currency_code'] ?? 'INR')),
            'subtotal_amount' => (float) ($invoice['subtotal_amount'] ?? 0),
            'tax_amount' => (float) ($invoice['tax_amount'] ?? 0),
            'total_amount' => (float) ($invoice['total_amount'] ?? 0),
            'amount_received' => $received,
            'balance_due' => $balance,
            'due_days' => $dueDays,
            'aging_bucket' => $aging,
            'approval_status' => (string) ($invoice['approval_status'] ?? 'Approved'),
            'invoice_status' => (string) ($invoice['invoice_status'] ?? 'Open'),
            'priority' => (string) ($invoice['priority'] ?? 'Normal'),
            'receivable_status' => $status,
            'source_module' => 'finance',
            'source_type' => 'manual',
            'source_id' => (int) ($invoice['id'] ?? 0),
            'source_voucher_id' => isset($invoice['source_voucher_id']) ? $invoice['source_voucher_id'] : null,
            'source_voucher_no' => isset($invoice['source_voucher_no']) ? $invoice['source_voucher_no'] : null,
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
            'deleted_at' => null,
        );

        $existing = $this->db->table('finance_ar_receivables')
            ->where('company_id', $companyId)
            ->where('invoice_no', $invoiceNo)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing) {
            $this->db->table('finance_ar_receivables')->where('id', (int) $existing['id'])->update($this->filterExisting('finance_ar_receivables', $data));
        } else {
            $data['created_by'] = $userId > 0 ? $userId : null;
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('finance_ar_receivables')->insert($this->filterExisting('finance_ar_receivables', $data));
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

    protected function reconcileInvoiceTotals($companyId, $invoiceId, $userId = 0)
    {
        $invoice = $this->loadInvoice((int) $companyId, (int) $invoiceId);
        if (!$invoice) {
            return;
        }

        $subtotal = round((float) ($invoice['subtotal_amount'] ?? 0), 2);
        $tax = round((float) ($invoice['tax_amount'] ?? 0), 2);
        $tds = round((float) ($invoice['tds_amount'] ?? 0), 2);
        $tdsPercent = round((float) ($invoice['tds_percent'] ?? 0), 4);
        if ($tds <= 0 && $tdsPercent > 0 && $subtotal > 0) {
            $tds = round(($subtotal * $tdsPercent) / 100, 2);
        }
        $total = round(max(0, $subtotal + $tax - $tds), 2);
        $received = round((float) ($invoice['received_amount'] ?? 0), 2);
        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0), 2);
        $balance = round(max(0, $total - $received - $advance - $cn), 2);

        $dueDate = (string) ($invoice['due_date'] ?? '');
        if ($dueDate === '' && !empty($invoice['invoice_date'])) {
            $days = 0;
            if (!empty($invoice['payment_terms']) && preg_match('/(\d+)/', (string) $invoice['payment_terms'], $m)) {
                $days = (int) $m[1];
            }
            if ($days > 0) {
                $dueDate = date('Y-m-d', strtotime((string) $invoice['invoice_date'] . ' +' . $days . ' days'));
            }
        }

        $patch = array(
            'total_amount' => $total,
            'balance_due' => $balance,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($this->db->fieldExists('tds_amount', 'finance_ar_invoices')) {
            $patch['tds_amount'] = $tds;
        }
        if ($dueDate !== '') {
            $patch['due_date'] = $dueDate;
        }
        if ($userId > 0) {
            $patch['updated_by'] = (int) $userId;
        }

        // Persist standalone fields that may not be in model save_columns yet.
        $extra = array(
            'payment_terms' => isset($invoice['payment_terms']) ? $invoice['payment_terms'] : null,
            'income_ledger_id' => isset($invoice['income_ledger_id']) ? $invoice['income_ledger_id'] : null,
            'income_ledger_name' => isset($invoice['income_ledger_name']) ? $invoice['income_ledger_name'] : null,
            'tds_percent' => isset($invoice['tds_percent']) ? $invoice['tds_percent'] : null,
            'tds_section' => isset($invoice['tds_section']) ? $invoice['tds_section'] : null,
            'advance_adjusted' => $advance,
            'credit_note_adjusted' => $cn,
            'source_type' => 'manual',
            'source_module' => 'finance',
            'attachment_name' => isset($invoice['attachment_name']) ? $invoice['attachment_name'] : null,
            'attachment_path' => isset($invoice['attachment_path']) ? $invoice['attachment_path'] : null,
        );
        foreach ($extra as $k => $v) {
            if ($v !== null) {
                $patch[$k] = $v;
            }
        }

        $this->db->table('finance_ar_invoices')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $invoiceId)
            ->update($this->filterExisting('finance_ar_invoices', $patch));
    }

    protected function flattenArUiRow($row)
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

    protected function loadInvoice($companyId, $id)
    {
        if (!$this->db->tableExists('finance_ar_invoices') || $id <= 0) {
            return null;
        }
        return $this->db->table('finance_ar_invoices')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
    }

    protected function loadReceipt($companyId, $id)
    {
        return $this->db->table('finance_ar_customer_receipts')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
    }

    protected function findInvoiceByNumber($companyId, $invoiceNumber)
    {
        return $this->db->table('finance_ar_invoices')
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
     * Sales ₹1,00,000 + ₹18,000 GST:
     * Dr Receivable 1,18,000 / Cr Sales 1,00,000 / Cr Output GST 18,000.
     */
    protected function buildSalesVoucherLines(array $accounts, $subtotal, $tax, $tds, $netReceivable, $tdsSection = '')
    {
        $subtotal = round((float) $subtotal, 2);
        $tax = round((float) $tax, 2);
        $tds = round((float) $tds, 2);
        $netReceivable = round((float) $netReceivable, 2);
        if ($subtotal <= 0) {
            $subtotal = round(max(0, $netReceivable - $tax + $tds), 2);
        }
        if ($netReceivable <= 0) {
            $netReceivable = round(max(0, $subtotal + $tax - $tds), 2);
        }
        if ($subtotal <= 0 && $netReceivable <= 0) {
            throw new RuntimeException('Sales voucher amount must be greater than zero.');
        }

        $lines = array(
            array(
                'account_id' => $accounts['receivable']['id'],
                'account_name' => $accounts['receivable']['name'],
                'debit' => $netReceivable,
                'credit' => 0,
                'description' => 'Customer receivable',
            ),
        );
        if ($tds > 0.009) {
            if (empty($accounts['tds']['id'])) {
                throw new RuntimeException('TDS Receivable ledger is required when TDS amount > 0.');
            }
            $lines[] = array(
                'account_id' => $accounts['tds']['id'],
                'account_name' => $accounts['tds']['name'],
                'debit' => $tds,
                'credit' => 0,
                'description' => 'TDS ' . trim((string) $tdsSection),
            );
        }
        $lines[] = array(
            'account_id' => $accounts['income']['id'],
            'account_name' => $accounts['income']['name'],
            'debit' => 0,
            'credit' => $subtotal,
            'description' => 'Income / sales (exclusive of GST)',
        );
        if ($tax > 0.009) {
            if (empty($accounts['output_gst']['id'])) {
                throw new RuntimeException('Output GST ledger is required when tax_amount > 0. Create an Output GST / GST Output ledger.');
            }
            $lines[] = array(
                'account_id' => $accounts['output_gst']['id'],
                'account_name' => $accounts['output_gst']['name'],
                'debit' => 0,
                'credit' => $tax,
                'description' => 'Output GST',
            );
        }

        return $lines;
    }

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

    protected function refreshInvoiceReceivedFromPostedReceipts($companyId, $invoiceId, $userId)
    {
        $invoice = $this->loadInvoice($companyId, $invoiceId);
        if (!$invoice) {
            return;
        }

        $invoiceNo = (string) ($invoice['invoice_number'] ?? '');
        $received = 0.0;
        if ($invoiceNo !== '' && $this->db->tableExists('finance_ar_customer_receipts')) {
            $builder = $this->db->table('finance_ar_customer_receipts')
                ->select('amount, source_voucher_id')
                ->where('company_id', (int) $companyId)
                ->where('invoice_reference', $invoiceNo);
            if ($this->db->fieldExists('deleted_at', 'finance_ar_customer_receipts')) {
                $builder->where('deleted_at', null);
            }
            $receipts = $builder->get()->getResultArray();
            $seenVouchers = array();
            foreach ($receipts as $row) {
                $vid = (int) ($row['source_voucher_id'] ?? 0);
                if ($vid <= 0 || isset($seenVouchers[$vid]) || !$this->isPostedVoucher($companyId, $vid)) {
                    continue;
                }
                $seenVouchers[$vid] = true;
                $received = round($received + (float) ($row['amount'] ?? 0), 2);
            }
        }

        $total = round((float) ($invoice['total_amount'] ?? 0), 2);
        $advance = round((float) ($invoice['advance_adjusted'] ?? 0), 2);
        $cn = round((float) ($invoice['credit_note_adjusted'] ?? 0), 2);
        $balance = round(max(0, $total - $received - $advance - $cn), 2);
        $status = $balance <= 0 ? 'Received' : ($received > 0 ? 'Partially Received' : (string) ($invoice['invoice_status'] ?? 'Open'));

        $this->db->table('finance_ar_invoices')
            ->where('company_id', $companyId)
            ->where('id', $invoiceId)
            ->update($this->filterExisting('finance_ar_invoices', array(
                'received_amount' => $received,
                'balance_due' => $balance,
                'invoice_status' => $status,
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            )));

        $this->upsertReceivableRegister($companyId, $this->loadInvoice($companyId, $invoiceId), $userId);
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
