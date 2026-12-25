<?php

namespace App\Services\finance;

use Config\Finance_Database;
use CodeIgniter\Database\BaseConnection;

/**
 * Creates finance posting requests (and optional direct GL post) when sub-ledger records are saved.
 * PHP 7.4.33 compatible.
 */
class FinanceSubLedgerPostingService
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinancePostingRequestEngine */
    protected $engine;

    /** @var FinancePostingControlService */
    protected $postingControl;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->engine = new FinancePostingRequestEngine($this->db);
        $this->postingControl = new FinancePostingControlService($this->db);
    }

    public function afterModuleSave(int $companyId, int $userId, string $module, string $tab, string $table, int $recordId, array $row, bool $force = false): array
    {
        $companyId = (int) $companyId;
        $recordId = (int) $recordId;
        $userId = (int) $userId;

        if ($companyId <= 0 || $recordId <= 0 || $table === '') {
            return array('posted' => false, 'skipped' => true, 'message' => 'Invalid sub-ledger posting context.');
        }

        if (!$force && $this->isAlreadyPosted($table, $recordId, $companyId, $row)) {
            return array('posted' => false, 'skipped' => true, 'message' => 'Record is already posted to GL.');
        }

        // Standalone AP/AR already created a voucher — do not queue a second Requests workflow.
        if (!empty($row['source_voucher_id'])) {
            return array(
                'posted' => true,
                'skipped' => true,
                'success' => true,
                'voucher_id' => (int) $row['source_voucher_id'],
                'voucher_no' => (string) ($row['source_voucher_no'] ?? ''),
                'message' => 'Already linked to voucher ' . (string) ($row['source_voucher_no'] ?? $row['source_voucher_id']) . '.',
            );
        }

        $event = $this->buildEvent($module, $tab, $table, $recordId, $row);
        if ($event === null) {
            $message = method_exists($this, 'explainUnmatchedEvent')
                ? $this->explainUnmatchedEvent($module, $tab, $row)
                : 'No GL posting rule matched this record. Check status and amount, save the record, then try Post to GL again.';

            return array(
                'posted' => false,
                'skipped' => true,
                'success' => false,
                'message' => $message,
            );
        }

        $event['company_id'] = $companyId;
        $event['requested_by'] = $userId > 0 ? $userId : null;
        $event['source_table'] = $table;
        $event['source_id'] = $recordId;
        $event['sync_key'] = strtolower($module) . ':' . strtolower($tab) . ':' . $table . ':' . $recordId;
        $event['source_type'] = !empty($row['source_type']) ? (string) $row['source_type'] : 'manual';

        // Standalone AP/AR workflows own GL posting. Auto-posting on save caused
        // duplicate vouchers (payment applied twice, two receipt events).
        $manualModules = array('accounts-payable', 'accounts-receivable');
        $moduleKey = strtolower($module);
        $tabKey = strtolower($tab);
        if (in_array($moduleKey, $manualModules, true) && !$force) {
            $ownedTabs = array('invoices', 'payments', 'receipts', 'payable', 'receivable');
            if (in_array($tabKey, $ownedTabs, true)) {
                return array(
                    'posted' => false,
                    'skipped' => true,
                    'success' => true,
                    'message' => 'AP/AR GL posting is owned by the standalone workflow (not save-time auto-post).',
                );
            }
        }

        return $this->executePosting($companyId, $userId, $event, $table, $recordId, $force);
    }

    protected function executePosting(int $companyId, int $userId, array $event, string $table, int $recordId, bool $forceDirectPost = false): array
    {
        $created = $this->engine->createRequest($event);
        if (empty($created['success'])) {
            return array(
                'posted' => false,
                'success' => false,
                'message' => (string) ($created['message'] ?? 'Posting request could not be created.'),
            );
        }

        $requestId = (int) ($created['request_id'] ?? 0);
        $mode = strtolower($this->postingControl->getPostingMode($companyId));
        $directModes = array('direct posting', 'direct_posting', 'direct');

        if ($forceDirectPost || in_array($mode, $directModes, true)) {
            $this->engine->approveRequest($companyId, $requestId, $userId > 0 ? $userId : null);
            $posted = $this->engine->postRequest($companyId, $requestId, $userId > 0 ? $userId : null);

            if (!empty($posted['success'])) {
                $this->markSourcePosted($table, $recordId, $companyId, array(
                    'gl_posting_status' => 'Posted',
                    'posting_request_id' => $requestId,
                    'voucher_id' => (int) ($posted['voucher_id'] ?? 0),
                    'voucher_no' => (string) ($posted['voucher_no'] ?? ''),
                    'gl_posted_at' => date('Y-m-d H:i:s'),
                ));

                return array(
                    'posted' => true,
                    'success' => true,
                    'direct' => true,
                    'posting_request_id' => $requestId,
                    'voucher_id' => (int) ($posted['voucher_id'] ?? 0),
                    'voucher_no' => (string) ($posted['voucher_no'] ?? ''),
                    'message' => 'Posted to General Ledger via voucher ' . (string) ($posted['voucher_no'] ?? $requestId) . ' (direct — no Requests approval needed).',
                );
            }

            return array(
                'posted' => false,
                'success' => false,
                'posting_request_id' => $requestId,
                'message' => (string) ($posted['message'] ?? 'Posting request created but GL post failed. Check Requests queue.'),
            );
        }

        $this->markSourcePosted($table, $recordId, $companyId, array(
            'gl_posting_status' => 'Pending Approval',
            'posting_request_id' => $requestId,
        ));

        return array(
            'posted' => false,
            'queued' => true,
            'success' => true,
            'posting_request_id' => $requestId,
            'message' => 'GL posting request #' . $requestId . ' queued for approval. Open Administration → Requests → Posting Requests, then click Approve & Post to create the GL voucher.',
        );
    }

    protected function buildEvent(string $module, string $tab, string $table, int $recordId, array $row): ?array
    {
        $module = strtolower(trim($module));
        $tab = strtolower(trim($tab));

        if ($module === 'accounts-payable') {
            return $this->buildAccountsPayableEvent($tab, $row);
        }
        if ($module === 'accounts-receivable') {
            return $this->buildAccountsReceivableEvent($tab, $row);
        }
        if ($module === 'inventory') {
            return $this->buildInventoryEvent($tab, $row);
        }
        if ($module === 'assets') {
            return $this->buildAssetsEvent($tab, $row);
        }
        if ($module === 'payroll-finance') {
            return $this->buildPayrollEvent($tab, $row);
        }

        return null;
    }

    protected function buildAccountsPayableEvent(string $tab, array $row): ?array
    {
        $amount = $this->money($row['total_amount'] ?? ($row['balance_due'] ?? ($row['amount'] ?? 0)));
        if ($amount <= 0) {
            return null;
        }

        if ($tab === 'invoices' || $tab === 'payable') {
            $approval = strtolower((string) ($row['approval_status'] ?? ''));
            $status = strtolower((string) ($row['invoice_status'] ?? ($row['payable_status'] ?? '')));
            if (!in_array($approval, array('approved', ''), true) && $tab === 'invoices') {
                return null;
            }
            if (in_array($status, array('draft', 'cancelled', 'paid', 'rejected'), true)) {
                return null;
            }

            return array(
                'source_module' => 'accounts-payable',
                'source_ref_no' => (string) ($row['invoice_number'] ?? ('AP-INV-' . ($row['id'] ?? ''))),
                'event_type' => 'procurement_vendor_invoice',
                'event_date' => (string) ($row['invoice_date'] ?? ($row['due_date'] ?? date('Y-m-d'))),
                'amount' => $amount,
                'tax_amount' => $this->money($row['tax_amount'] ?? 0),
                'total_amount' => $amount,
                'party_type' => 'vendor',
                'party_id' => (int) ($row['vendor_id'] ?? 0) ?: null,
                'party_name' => (string) ($row['vendor_name'] ?? 'Vendor'),
                'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
                'narration' => 'AP purchase invoice ' . (string) ($row['invoice_number'] ?? ''),
            );
        }

        if ($tab === 'payments') {
            $paymentStatus = strtolower((string) ($row['payment_status'] ?? ''));
            $approval = strtolower((string) ($row['approval_status'] ?? ''));
            if ($paymentStatus !== 'paid') {
                return null;
            }
            if ($approval !== '' && $approval !== 'approved') {
                return null;
            }

            return array(
                'source_module' => 'accounts-payable',
                'source_ref_no' => (string) ($row['payment_number'] ?? ('AP-PAY-' . ($row['id'] ?? ''))),
                'event_type' => 'vendor_payment',
                'event_date' => (string) ($row['payment_date'] ?? date('Y-m-d')),
                'amount' => $amount,
                'total_amount' => $amount,
                'party_type' => 'vendor',
                'party_id' => (int) ($row['vendor_id'] ?? 0) ?: null,
                'party_name' => (string) ($row['vendor_name'] ?? 'Vendor'),
                'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
                'narration' => 'AP vendor payment ' . (string) ($row['payment_number'] ?? ''),
            );
        }

        return null;
    }

    protected function buildAccountsReceivableEvent(string $tab, array $row): ?array
    {
        $amount = $this->money($row['total_amount'] ?? ($row['balance_due'] ?? ($row['amount_received'] ?? ($row['amount'] ?? 0))));
        if ($amount <= 0) {
            return null;
        }

        if (in_array($tab, array('invoices', 'receivable', 'sales'), true)) {
            $status = strtolower((string) ($row['invoice_status'] ?? ($row['receivable_status'] ?? ($row['status'] ?? ''))));
            if (in_array($status, array('draft', 'cancelled', 'paid', 'rejected'), true)) {
                return null;
            }

            return array(
                'source_module' => 'accounts-receivable',
                'source_ref_no' => (string) ($row['invoice_number'] ?? ('AR-INV-' . ($row['id'] ?? ''))),
                'event_type' => 'customer_invoice',
                'event_date' => (string) ($row['invoice_date'] ?? ($row['due_date'] ?? date('Y-m-d'))),
                'amount' => $amount,
                'tax_amount' => $this->money($row['tax_amount'] ?? 0),
                'total_amount' => $amount,
                'party_type' => 'customer',
                'party_id' => (int) ($row['customer_id'] ?? 0) ?: null,
                'party_name' => (string) ($row['customer_name'] ?? 'Customer'),
                'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
                'narration' => 'AR customer invoice ' . (string) ($row['invoice_number'] ?? ''),
            );
        }

        if (in_array($tab, array('receipts', 'collections'), true)) {
            $status = strtolower((string) ($row['receipt_status'] ?? ($row['status'] ?? '')));
            if (!in_array($status, array('received', 'cleared', 'posted', 'paid'), true)) {
                return null;
            }

            return array(
                'source_module' => 'accounts-receivable',
                'source_ref_no' => (string) ($row['receipt_number'] ?? ($row['invoice_number'] ?? ('AR-RCP-' . ($row['id'] ?? '')))),
                'event_type' => 'customer_receipt',
                'event_date' => (string) ($row['receipt_date'] ?? ($row['payment_date'] ?? date('Y-m-d'))),
                'amount' => $amount,
                'total_amount' => $amount,
                'party_type' => 'customer',
                'party_name' => (string) ($row['customer_name'] ?? 'Customer'),
                'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
                'narration' => 'AR customer receipt',
            );
        }

        return null;
    }

    protected function buildInventoryEvent(string $tab, array $row): ?array
    {
        if ($tab !== 'movement') {
            return null;
        }

        $status = strtolower((string) ($row['status'] ?? ''));
        if ($status !== 'posted') {
            return null;
        }

        $amount = $this->resolveInventoryAmount($row);
        if ($amount <= 0) {
            return null;
        }

        $movementType = strtolower((string) ($row['movement_type'] ?? ''));
        $eventType = 'inventory_grn';
        if (strpos($movementType, 'adjust') !== false || strpos($movementType, 'return') !== false) {
            $eventType = 'inventory_adjustment';
        }

        return array(
            'source_module' => 'inventory',
            'source_ref_no' => (string) ($row['movement_no'] ?? ('INV-MOV-' . ($row['id'] ?? ''))),
            'event_type' => $eventType,
            'event_date' => (string) ($row['movement_date'] ?? date('Y-m-d')),
            'amount' => $amount,
            'total_amount' => $amount,
            'party_type' => 'inventory',
            'party_name' => (string) ($row['item_name'] ?? 'Inventory item'),
            'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
            'narration' => 'Inventory movement ' . (string) ($row['movement_no'] ?? ''),
        );
    }

    protected function buildAssetsEvent(string $tab, array $row): ?array
    {
        if ($tab === 'register') {
            $status = strtolower((string) ($row['status'] ?? ''));
            $amount = $this->money($row['cost'] ?? ($row['book_value'] ?? ($row['purchase_cost'] ?? 0)));
            if ($amount <= 0 || !in_array($status, array('active', 'in use', 'capitalized'), true)) {
                return null;
            }
            if (!empty($row['source_voucher_id'])) {
                return null;
            }

            return array(
                'source_module' => 'assets',
                'source_ref_no' => (string) ($row['asset_code'] ?? ('AST-' . ($row['id'] ?? ''))),
                'event_type' => 'asset_capitalization',
                'event_date' => (string) ($row['purchase_date'] ?? date('Y-m-d')),
                'amount' => $amount,
                'total_amount' => $amount,
                'party_type' => 'asset',
                'party_name' => (string) ($row['asset_name'] ?? 'Fixed asset'),
                'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
                'narration' => 'Asset capitalization ' . (string) ($row['asset_name'] ?? ''),
            );
        }

        if ($tab === 'depreciation') {
            $status = strtolower((string) ($row['status'] ?? ''));
            $amount = $this->money($row['depreciation_amount'] ?? ($row['amount'] ?? 0));
            if ($amount <= 0 || !in_array($status, array('posted', 'approved'), true)) {
                return null;
            }

            return array(
                'source_module' => 'assets',
                'source_ref_no' => (string) ($row['dep_no'] ?? ($row['depreciation_no'] ?? ('DEP-' . ($row['id'] ?? '')))),
                'event_type' => 'asset_depreciation',
                'event_date' => (string) ($row['posting_date'] ?? ($row['depreciation_date'] ?? ($row['period_end'] ?? date('Y-m-d')))),
                'amount' => $amount,
                'total_amount' => $amount,
                'party_type' => 'asset',
                'party_name' => (string) ($row['asset_name'] ?? 'Fixed asset'),
                'narration' => 'Asset depreciation ' . (string) ($row['ams_asset_id'] ?? $row['asset_name'] ?? ''),
            );
        }

        if ($tab === 'disposal') {
            $status = strtolower((string) ($row['status'] ?? ''));
            if (!in_array($status, array('posted', 'approved', 'disposed'), true)) {
                return null;
            }
            $life = new FinanceAssetLifecycleService($this->db);
            $row = $life->hydrateDisposalAccounting($row);
            $lines = $life->buildDisposalJournalLines($row);
            $amount = $this->money($row['original_cost'] ?? ($row['net_book_value'] ?? ($row['book_value'] ?? 0)));
            if ($amount <= 0) {
                $amount = $this->money($row['proceeds'] ?? ($row['sale_value'] ?? 0));
            }
            if ($amount <= 0 && empty($lines)) {
                return null;
            }
            return array(
                'source_module' => 'assets',
                'source_ref_no' => (string) ($row['disposal_no'] ?? ('DSP-' . ($row['id'] ?? ''))),
                'event_type' => 'asset_disposal',
                'event_date' => (string) ($row['posting_date'] ?? ($row['disposal_date'] ?? date('Y-m-d'))),
                'amount' => $amount,
                'total_amount' => $amount,
                'party_type' => 'asset',
                'party_name' => (string) ($row['asset_name'] ?? 'Fixed asset'),
                'narration' => 'Asset disposal ' . (string) ($row['ams_asset_id'] ?? $row['asset_name'] ?? ''),
                'lines' => $lines,
                'original_cost' => $row['original_cost'],
                'accumulated_depreciation' => $row['accumulated_depreciation'],
                'net_book_value' => $row['net_book_value'],
                'proceeds' => $row['proceeds'],
                'disposal_expenses' => $row['disposal_expenses'],
                'gain_loss' => $row['gain_loss'],
            );
        }

        return null;
    }

    protected function buildPayrollEvent(string $tab, array $row): ?array
    {
        $status = strtolower(trim((string) ($row['status'] ?? '')));
        $amount = $this->resolvePayrollAmount($tab, $row);

        if ($tab === 'salary') {
            $allowed = array('prepared', 'approved', 'posted', 'paid', 'processed');
            if (!in_array($status, $allowed, true)) {
                return null;
            }
            if ($amount <= 0) {
                return null;
            }

            return array(
                'source_module' => 'payroll-finance',
                'source_ref_no' => (string) ($row['payroll_no'] ?? ('PAY-SAL-' . ($row['id'] ?? ''))),
                'event_type' => 'payroll_accrual',
                'event_date' => (string) ($row['record_date'] ?? date('Y-m-d')),
                'amount' => $amount,
                'total_amount' => $amount,
                'party_type' => 'employee',
                'party_name' => (string) ($row['employee_name'] ?? 'Payroll salary'),
                'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
                'narration' => 'Payroll salary accrual ' . (string) ($row['payroll_no'] ?? ''),
            );
        }

        if ($tab === 'journal' && in_array($status, array('posted', 'approved'), true)) {
            if ($amount <= 0) {
                return null;
            }

            return array(
                'source_module' => 'payroll-finance',
                'source_ref_no' => (string) ($row['journal_no'] ?? ('PJ-' . ($row['id'] ?? ''))),
                'event_type' => 'payroll_accrual',
                'event_date' => (string) ($row['journal_date'] ?? date('Y-m-d')),
                'amount' => $amount,
                'total_amount' => $amount,
                'party_type' => 'payroll',
                'party_name' => (string) ($row['account_name'] ?? 'Payroll journal'),
                'narration' => 'Payroll journal ' . (string) ($row['journal_no'] ?? ''),
            );
        }

        if (!in_array($tab, array('disbursement', 'payment'), true)) {
            return null;
        }

        if (!in_array($status, array('paid', 'approved', 'processed'), true)) {
            return null;
        }

        if ($amount <= 0) {
            return null;
        }

        return array(
            'source_module' => 'payroll-finance',
            'source_ref_no' => (string) ($row['payment_no'] ?? ($row['payroll_month'] ?? ('PAY-' . ($row['id'] ?? '')))),
            'event_type' => 'payroll_payment',
            'event_date' => (string) ($row['payment_date'] ?? date('Y-m-d')),
            'amount' => $amount,
            'total_amount' => $amount,
            'party_type' => 'employee',
            'party_name' => (string) ($row['branch_name'] ?? 'Payroll batch'),
            'branch_id' => (int) ($row['branch_id'] ?? 0) ?: null,
            'narration' => 'Payroll disbursement ' . (string) ($row['payment_no'] ?? ''),
        );
    }

    protected function resolvePayrollAmount(string $tab, array $row): float
    {
        $amount = $this->money($row['net_payable'] ?? ($row['amount'] ?? ($row['net_amount'] ?? 0)));
        if ($amount > 0) {
            return $amount;
        }

        if ($tab === 'salary' || $tab === 'payslip') {
            $gross = $this->money($row['basic_salary'] ?? 0)
                + $this->money($row['allowances'] ?? 0)
                + $this->money($row['overtime_amount'] ?? 0)
                + $this->money($row['bonus_amount'] ?? 0)
                + $this->money($row['gross_salary'] ?? 0);
            $ded = $this->money($row['total_deductions'] ?? 0);
            if ($ded <= 0) {
                $ded = $this->money($row['pf_amount'] ?? 0)
                    + $this->money($row['esi_amount'] ?? 0)
                    + $this->money($row['tds_amount'] ?? 0)
                    + $this->money($row['lop_amount'] ?? 0)
                    + $this->money($row['other_deductions'] ?? 0)
                    + $this->money($row['deductions'] ?? 0);
            }
            return round(max(0, $gross - $ded), 2);
        }

        return 0.0;
    }

    protected function resolveInventoryAmount(array $row): float
    {
        $amount = $this->money($row['value_amount'] ?? ($row['stock_value'] ?? 0));
        if ($amount > 0) {
            return $amount;
        }

        $qty = $this->money($row['quantity'] ?? 0);
        $unitCost = $this->money($row['unit_cost'] ?? ($row['average_cost'] ?? 0));
        if ($qty > 0 && $unitCost > 0) {
            return round($qty * $unitCost, 2);
        }

        return 0.0;
    }

    protected function explainUnmatchedEvent(string $module, string $tab, array $row): string
    {
        $module = strtolower(trim($module));
        $tab = strtolower(trim($tab));
        $status = trim((string) ($row['status'] ?? ''));
        $statusKey = strtolower($status);

        if ($module === 'inventory' && $tab === 'movement') {
            $amount = $this->resolveInventoryAmount($row);
            if ($statusKey !== 'posted') {
                return 'Cannot post to GL: movement status must be Posted (current: "' . ($status !== '' ? $status : 'blank') . '"). Edit the row, set Status to Posted, save, then try again.';
            }
            if ($amount <= 0) {
                return 'Cannot post to GL: movement value is zero or missing. Enter Value (or Quantity × Unit Cost), save, then try Post to GL again.';
            }
        }

        if ($module === 'payroll-finance') {
            if ($tab === 'salary') {
                $amount = $this->resolvePayrollAmount($tab, $row);
                if ($amount <= 0) {
                    return 'Cannot post to GL: Net Payable is zero or missing. Edit the row and ensure Basic Salary, Allowances and deductions are filled, then save before posting.';
                }
                if (!in_array($statusKey, array('prepared', 'approved', 'posted', 'paid', 'processed'), true)) {
                    return 'Cannot post to GL: Salary status is "' . ($status !== '' ? $status : 'blank') . '". Set status to Prepared, Approved, Posted, or Paid first.';
                }
            }
            if (in_array($tab, array('disbursement', 'payment'), true)) {
                $amount = $this->resolvePayrollAmount($tab, $row);
                if ($amount <= 0) {
                    return 'Cannot post to GL: disbursement amount is zero or missing.';
                }
                if (!in_array($statusKey, array('paid', 'approved', 'processed'), true)) {
                    return 'Cannot post to GL: disbursement status must be Paid or Approved (current: "' . ($status !== '' ? $status : 'blank') . '").';
                }
            }
        }

        if ($module === 'accounts-payable') {
            $amount = $this->money($row['total_amount'] ?? ($row['balance_due'] ?? ($row['amount'] ?? 0)));
            if ($amount <= 0) {
                return 'Cannot post to GL: invoice or payment amount is zero or missing.';
            }
            if ($tab === 'payments' && $statusKey !== 'paid') {
                return 'Cannot post to GL: payment status must be Paid (current: "' . ($status !== '' ? $status : 'blank') . '").';
            }
        }

        if ($module === 'accounts-receivable') {
            $amount = $this->money($row['total_amount'] ?? ($row['balance_due'] ?? ($row['amount_received'] ?? ($row['amount'] ?? 0))));
            if ($amount <= 0) {
                return 'Cannot post to GL: invoice or receipt amount is zero or missing.';
            }
        }

        return 'No GL posting rule matched this record. Check status and amount, save the record, then try Post to GL again.';
    }

    protected function isAlreadyPosted(string $table, int $recordId, int $companyId, array $row): bool
    {
        $status = strtolower((string) ($row['gl_posting_status'] ?? ''));
        if (in_array($status, array('posted', 'completed'), true)) {
            return true;
        }

        if (!empty($row['voucher_id']) || !empty($row['posting_request_id'])) {
            return true;
        }

        if (!$this->db->tableExists('finance_module_posting_requests')) {
            return false;
        }

        $existing = $this->db->table('finance_module_posting_requests')
            ->where('company_id', $companyId)
            ->where('source_table', $table)
            ->where('source_id', $recordId)
            ->whereIn('status', array('pending', 'approved', 'posted'))
            ->countAllResults();

        return $existing > 0;
    }

    protected function markSourcePosted(string $table, int $recordId, int $companyId, array $data): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }

        $fields = $this->db->getFieldNames($table);
        $update = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $fields, true)) {
                $update[$key] = $value;
            }
        }

        if (empty($update)) {
            return;
        }

        if (in_array('updated_at', $fields, true)) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }

        $this->db->table($table)
            ->where('id', $recordId)
            ->where('company_id', $companyId)
            ->update($update);
    }

    protected function money($value): float
    {
        if (is_string($value)) {
            $value = preg_replace('/[^0-9.\-]/', '', $value);
        }

        return round((float) $value, 2);
    }
}
