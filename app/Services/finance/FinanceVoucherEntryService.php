<?php

namespace App\Services\finance;

use Config\Finance_Database;
use RuntimeException;

/**
 * Compiles Tally-style voucher entry into AccountingEngine lines.
 * Does not replace balance validation, period lock, approval, or reversal.
 * PHP 7.4.33 compatible.
 */
class FinanceVoucherEntryService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function voucherTypes(): array
    {
        return array(
            array('key' => 'contra', 'title' => 'Contra', 'shortcut' => 'F4'),
            array('key' => 'payment', 'title' => 'Payment', 'shortcut' => 'F5'),
            array('key' => 'receipt', 'title' => 'Receipt', 'shortcut' => 'F6'),
            array('key' => 'journal', 'title' => 'Journal', 'shortcut' => 'F7'),
            array('key' => 'sales', 'title' => 'Sales', 'shortcut' => 'F8'),
            array('key' => 'purchase', 'title' => 'Purchase', 'shortcut' => 'F9'),
            array('key' => 'credit_note', 'title' => 'Credit Note', 'shortcut' => ''),
            array('key' => 'debit_note', 'title' => 'Debit Note', 'shortcut' => ''),
        );
    }

    /**
     * @return array{success:bool,message:string,accounting_view:array,engine_payload:array}
     */
    public function compile(int $companyId, array $entry): array
    {
        $type = strtolower(trim((string) ($entry['voucher_type'] ?? 'journal')));
        try {
            switch ($type) {
                case 'payment':
                    $compiled = $this->compilePayment($companyId, $entry);
                    break;
                case 'receipt':
                    $compiled = $this->compileReceipt($companyId, $entry);
                    break;
                case 'contra':
                    $compiled = $this->compileContra($companyId, $entry);
                    break;
                case 'journal':
                    $compiled = $this->compileJournal($companyId, $entry);
                    break;
                case 'purchase':
                    $compiled = $this->compilePurchase($companyId, $entry);
                    break;
                case 'sales':
                    $compiled = $this->compileSales($companyId, $entry);
                    break;
                case 'credit_note':
                    $compiled = $this->compileCreditNote($companyId, $entry);
                    break;
                case 'debit_note':
                    $compiled = $this->compileDebitNote($companyId, $entry);
                    break;
                default:
                    throw new RuntimeException('Unsupported voucher type.');
            }
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage(), 'accounting_view' => array(), 'engine_payload' => array());
        }

        $view = array();
        $dr = 0.0;
        $cr = 0.0;
        foreach ($compiled['lines'] as $line) {
            $view[] = array(
                'side' => ((float) $line['debit'] > 0) ? 'Dr' : 'Cr',
                'account_name' => (string) ($line['display_name'] ?? $line['account_name'] ?? ''),
                'amount' => round(((float) $line['debit'] > 0) ? (float) $line['debit'] : (float) $line['credit'], 2),
                'debit' => round((float) $line['debit'], 2),
                'credit' => round((float) $line['credit'], 2),
            );
            $dr += (float) $line['debit'];
            $cr += (float) $line['credit'];
        }

        $payload = array(
            'company_id' => $companyId,
            'branch_id' => isset($entry['branch_id']) ? $entry['branch_id'] : null,
            'voucher_type' => $type,
            'voucher_date' => (string) ($entry['voucher_date'] ?? date('Y-m-d')),
            'party_name' => (string) ($compiled['party_name'] ?? ($entry['party_name'] ?? '')),
            'reference_no' => (string) ($entry['reference_no'] ?? ($entry['bank_reference'] ?? '')),
            'payment_mode' => (string) ($entry['payment_mode'] ?? ''),
            'narration' => (string) ($entry['narration'] ?? ''),
            'source_module' => 'accounting-workspace',
            'source_type' => $type . '_entry',
            'lines' => $compiled['lines'],
        );

        return array(
            'success' => true,
            'message' => 'Accounting view ready.',
            'accounting_view' => $view,
            'totals' => array('debit' => round($dr, 2), 'credit' => round($cr, 2), 'difference' => round($dr - $cr, 2)),
            'engine_payload' => $payload,
            'allocations' => isset($compiled['allocations']) ? $compiled['allocations'] : array(),
            'subledger_id' => (int) ($compiled['subledger_id'] ?? 0),
        );
    }

    /**
     * @return array{success:bool,message:string,voucher_id:int,voucher_no:string,accounting_view:array}
     */
    public function save(int $companyId, int $userId, array $entry): array
    {
        (new FinanceAccountingWorkspaceSchemaService($this->db))->ensure();
        $compiled = $this->compile($companyId, $entry);
        if (empty($compiled['success'])) {
            return array('success' => false, 'message' => $compiled['message'], 'voucher_id' => 0, 'voucher_no' => '', 'accounting_view' => array());
        }

        $status = strtolower(trim((string) ($entry['status'] ?? 'draft')));
        if (in_array($status, array('pending', 'submit', 'submitted', 'pending_approval'), true)) {
            $status = 'pending_approval';
        }
        $payload = $compiled['engine_payload'];
        $payload['created_by'] = $userId;
        $payload['updated_by'] = $userId;
        $payload['posted_by'] = $userId;

        if ($status === 'posted') {
            $engine = new AccountingEngine($this->db);
            $posted = $engine->postVoucher($payload);
            if (empty($posted['success'])) {
                return array('success' => false, 'message' => (string) ($posted['message'] ?? 'Posting failed.'), 'voucher_id' => 0, 'voucher_no' => '', 'accounting_view' => $compiled['accounting_view']);
            }
            $voucherId = (int) ($posted['voucher_id'] ?? 0);
            if ($voucherId > 0 && !empty($compiled['allocations'])) {
                (new FinanceBillAllocationService($this->db))->saveAllocations(
                    $companyId,
                    $voucherId,
                    $compiled['allocations'],
                    (int) ($compiled['subledger_id'] ?? 0)
                );
            }
            return array(
                'success' => true,
                'message' => (string) ($posted['message'] ?? 'Voucher posted.'),
                'voucher_id' => $voucherId,
                'voucher_no' => (string) ($posted['voucher_no'] ?? ''),
                'accounting_view' => $compiled['accounting_view'],
                'totals' => $compiled['totals'],
            );
        }

        $payload['status'] = $status === 'pending_approval' ? 'pending_approval' : 'draft';
        $model = new \App\Models\finance\FinanceVouchersModel($this->db);
        try {
            $saved = $model->saveVoucher($payload);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage(), 'voucher_id' => 0, 'voucher_no' => '', 'accounting_view' => $compiled['accounting_view']);
        }
        return array(
            'success' => true,
            'message' => $status === 'pending_approval' ? 'Submitted for approval.' : 'Draft saved.',
            'voucher_id' => (int) ($saved['id'] ?? ($saved['voucher_id'] ?? 0)),
            'voucher_no' => (string) ($saved['voucher_no'] ?? ''),
            'accounting_view' => $compiled['accounting_view'],
            'totals' => $compiled['totals'],
        );
    }

    protected function compilePayment(int $companyId, array $entry): array
    {
        $bank = $this->requireLedger($companyId, (int) ($entry['account_id'] ?? 0), 'Select the cash/bank account.');
        $this->assertCashBank($bank, 'Payment Account must be Cash or Bank.');
        $particulars = isset($entry['particulars']) && is_array($entry['particulars']) ? $entry['particulars'] : array();
        if (empty($particulars) && !empty($entry['party_name'])) {
            $particulars[] = array(
                'party_name' => $entry['party_name'],
                'subledger_id' => (int) ($entry['subledger_id'] ?? 0),
                'amount' => (float) ($entry['amount'] ?? 0),
                'allocations' => isset($entry['allocations']) ? $entry['allocations'] : array(),
            );
        }
        $lines = array();
        $allocations = array();
        $partyName = '';
        $subledgerId = 0;
        $total = 0.0;
        foreach ($particulars as $row) {
            $amount = round((float) ($row['amount'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }
            $party = $this->resolveParty($companyId, $row, 'vendor');
            $lines[] = $this->line($party['account_id'], $party['account_name'], $amount, 0, $party['display_name'], $party['subledger_id'], 'vendor');
            $total += $amount;
            $partyName = $party['display_name'];
            $subledgerId = $party['subledger_id'];
            if (!empty($row['allocations']) && is_array($row['allocations'])) {
                foreach ($row['allocations'] as $alloc) {
                    $allocations[] = $alloc;
                }
            }
        }
        if ($total <= 0) {
            throw new RuntimeException('Enter at least one payment particular.');
        }
        $lines[] = $this->line((int) $bank['id'], (string) $bank['account_name'], 0, $total, (string) $bank['account_name']);
        return array('lines' => $lines, 'party_name' => $partyName, 'subledger_id' => $subledgerId, 'allocations' => $allocations);
    }

    protected function compileReceipt(int $companyId, array $entry): array
    {
        $bank = $this->requireLedger($companyId, (int) ($entry['account_id'] ?? 0), 'Select the cash/bank account.');
        $this->assertCashBank($bank, 'Receipt Account must be Cash or Bank.');
        $particulars = isset($entry['particulars']) && is_array($entry['particulars']) ? $entry['particulars'] : array();
        if (empty($particulars) && !empty($entry['party_name'])) {
            $particulars[] = array(
                'party_name' => $entry['party_name'],
                'subledger_id' => (int) ($entry['subledger_id'] ?? 0),
                'amount' => (float) ($entry['amount'] ?? 0),
                'allocations' => isset($entry['allocations']) ? $entry['allocations'] : array(),
            );
        }
        $lines = array();
        $allocations = array();
        $partyName = '';
        $subledgerId = 0;
        $total = 0.0;
        foreach ($particulars as $row) {
            $amount = round((float) ($row['amount'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }
            $party = $this->resolveParty($companyId, $row, 'customer');
            $lines[] = $this->line($party['account_id'], $party['account_name'], 0, $amount, $party['display_name'], $party['subledger_id'], 'customer');
            $total += $amount;
            $partyName = $party['display_name'];
            $subledgerId = $party['subledger_id'];
            if (!empty($row['allocations']) && is_array($row['allocations'])) {
                foreach ($row['allocations'] as $alloc) {
                    $allocations[] = $alloc;
                }
            }
        }
        if ($total <= 0) {
            throw new RuntimeException('Enter at least one receipt particular.');
        }
        array_unshift($lines, $this->line((int) $bank['id'], (string) $bank['account_name'], $total, 0, (string) $bank['account_name']));
        return array('lines' => $lines, 'party_name' => $partyName, 'subledger_id' => $subledgerId, 'allocations' => $allocations);
    }

    protected function compileContra(int $companyId, array $entry): array
    {
        $from = $this->requireLedger($companyId, (int) ($entry['from_account_id'] ?? 0), 'Select the From cash/bank account.');
        $to = $this->requireLedger($companyId, (int) ($entry['to_account_id'] ?? 0), 'Select the To cash/bank account.');
        $this->assertCashBank($from, 'Contra From must be Cash or Bank.');
        $this->assertCashBank($to, 'Contra To must be Cash or Bank.');
        $amount = round((float) ($entry['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new RuntimeException('Enter the contra amount.');
        }
        if ((int) $from['id'] === (int) $to['id']) {
            throw new RuntimeException('From and To accounts must be different.');
        }
        return array(
            'lines' => array(
                $this->line((int) $to['id'], (string) $to['account_name'], $amount, 0),
                $this->line((int) $from['id'], (string) $from['account_name'], 0, $amount),
            ),
            'party_name' => '',
        );
    }

    protected function compileJournal(int $companyId, array $entry): array
    {
        $rows = isset($entry['lines']) && is_array($entry['lines']) ? $entry['lines'] : array();
        $lines = array();
        foreach ($rows as $row) {
            $debit = round((float) ($row['debit'] ?? 0), 2);
            $credit = round((float) ($row['credit'] ?? 0), 2);
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }
            $ledger = $this->requireLedger($companyId, (int) ($row['account_id'] ?? 0), 'Each journal line needs a ledger.');
            $lines[] = $this->line((int) $ledger['id'], (string) $ledger['account_name'], $debit, $credit);
        }
        if (count($lines) < 2) {
            throw new RuntimeException('Journal needs at least two ledger lines.');
        }
        return array('lines' => $lines, 'party_name' => (string) ($entry['party_name'] ?? ''));
    }

    protected function compilePurchase(int $companyId, array $entry): array
    {
        $party = $this->resolveParty($companyId, $entry, 'vendor');
        $taxable = round((float) ($entry['taxable_amount'] ?? ($entry['amount'] ?? 0)), 2);
        $gst = $this->gstSplit($companyId, $entry, $taxable, 'input');
        $total = round($taxable + $gst['tax_total'], 2);
        if ($total <= 0) {
            throw new RuntimeException('Enter the purchase amount.');
        }
        $purchase = $this->findNamedLedger($companyId, array('Purchases', 'Purchase'), 'Purchase Accounts');
        if (!$purchase) {
            throw new RuntimeException('Create a Purchases ledger under Purchase Accounts.');
        }
        $lines = array($this->line((int) $purchase['id'], (string) $purchase['account_name'], $taxable, 0));
        foreach ($gst['lines'] as $gLine) {
            $lines[] = $gLine;
        }
        $lines[] = $this->line($party['account_id'], $party['account_name'], 0, $total, $party['display_name'], $party['subledger_id'], 'vendor');
        return array('lines' => $lines, 'party_name' => $party['display_name'], 'subledger_id' => $party['subledger_id']);
    }

    protected function compileSales(int $companyId, array $entry): array
    {
        $party = $this->resolveParty($companyId, $entry, 'customer');
        $taxable = round((float) ($entry['taxable_amount'] ?? ($entry['amount'] ?? 0)), 2);
        $gst = $this->gstSplit($companyId, $entry, $taxable, 'output');
        $total = round($taxable + $gst['tax_total'], 2);
        if ($total <= 0) {
            throw new RuntimeException('Enter the sales amount.');
        }
        $sales = $this->findNamedLedger($companyId, array('Sales'), 'Sales Accounts');
        if (!$sales) {
            throw new RuntimeException('Create a Sales ledger under Sales Accounts.');
        }
        $lines = array(
            $this->line($party['account_id'], $party['account_name'], $total, 0, $party['display_name'], $party['subledger_id'], 'customer'),
            $this->line((int) $sales['id'], (string) $sales['account_name'], 0, $taxable),
        );
        foreach ($gst['lines'] as $gLine) {
            $lines[] = $gLine;
        }
        return array('lines' => $lines, 'party_name' => $party['display_name'], 'subledger_id' => $party['subledger_id']);
    }

    protected function compileCreditNote(int $companyId, array $entry): array
    {
        $party = $this->resolveParty($companyId, $entry, 'customer');
        $taxable = round((float) ($entry['taxable_amount'] ?? ($entry['amount'] ?? 0)), 2);
        $gst = $this->gstSplit($companyId, $entry, $taxable, 'output');
        $total = round($taxable + $gst['tax_total'], 2);
        if ($total <= 0) {
            throw new RuntimeException('Enter the credit note amount.');
        }
        $sales = $this->findNamedLedger($companyId, array('Sales'), 'Sales Accounts');
        if (!$sales) {
            throw new RuntimeException('Create a Sales ledger under Sales Accounts.');
        }
        $lines = array($this->line((int) $sales['id'], (string) $sales['account_name'], $taxable, 0));
        foreach ($gst['lines'] as $gLine) {
            $lines[] = $this->line((int) $gLine['account_id'], (string) $gLine['account_name'], (float) $gLine['credit'], 0, (string) $gLine['account_name']);
        }
        $lines[] = $this->line($party['account_id'], $party['account_name'], 0, $total, $party['display_name'], $party['subledger_id'], 'customer');
        return array('lines' => $lines, 'party_name' => $party['display_name'], 'subledger_id' => $party['subledger_id']);
    }

    protected function compileDebitNote(int $companyId, array $entry): array
    {
        $party = $this->resolveParty($companyId, $entry, 'vendor');
        $taxable = round((float) ($entry['taxable_amount'] ?? ($entry['amount'] ?? 0)), 2);
        $gst = $this->gstSplit($companyId, $entry, $taxable, 'input');
        $total = round($taxable + $gst['tax_total'], 2);
        if ($total <= 0) {
            throw new RuntimeException('Enter the debit note amount.');
        }
        $purchase = $this->findNamedLedger($companyId, array('Purchases', 'Purchase'), 'Purchase Accounts');
        if (!$purchase) {
            throw new RuntimeException('Create a Purchases ledger under Purchase Accounts.');
        }
        $lines = array($this->line($party['account_id'], $party['account_name'], $total, 0, $party['display_name'], $party['subledger_id'], 'vendor'));
        $lines[] = $this->line((int) $purchase['id'], (string) $purchase['account_name'], 0, $taxable);
        foreach ($gst['lines'] as $gLine) {
            $lines[] = $this->line((int) $gLine['account_id'], (string) $gLine['account_name'], 0, (float) $gLine['debit'], (string) $gLine['account_name']);
        }
        return array('lines' => $lines, 'party_name' => $party['display_name'], 'subledger_id' => $party['subledger_id']);
    }

    protected function gstSplit(int $companyId, array $entry, $taxable, $direction): array
    {
        $taxable = round((float) $taxable, 2);
        $explicit = round((float) ($entry['tax_amount'] ?? 0), 2);
        $rate = round((float) ($entry['gst_rate'] ?? 0), 2);
        $intra = !empty($entry['intra_state']);
        if ($explicit <= 0 && $rate > 0) {
            $explicit = round($taxable * $rate / 100, 2);
        }
        $lines = array();
        if ($explicit <= 0) {
            return array('tax_total' => 0.0, 'lines' => $lines);
        }
        $isInput = $direction === 'input';
        if ($intra) {
            $half = round($explicit / 2, 2);
            $cgstName = $isInput ? array('Input CGST', 'CGST Input') : array('Output CGST', 'CGST Output');
            $sgstName = $isInput ? array('Input SGST', 'SGST Input') : array('Output SGST', 'SGST Output');
            $cgst = $this->findLedgerByNames($companyId, $cgstName);
            $sgst = $this->findLedgerByNames($companyId, $sgstName);
            if ($cgst && $sgst) {
                $lines[] = $this->taxLine($cgst, $half, $isInput);
                $lines[] = $this->taxLine($sgst, $explicit - $half, $isInput);
                return array('tax_total' => $explicit, 'lines' => $lines);
            }
        }
        $names = $isInput
            ? array('Input GST', 'GST Input', 'Input IGST')
            : array('Output GST', 'GST Output', 'Output IGST');
        $gst = $this->findLedgerByNames($companyId, $names);
        if (!$gst) {
            throw new RuntimeException($isInput
                ? 'Input GST ledger is required when tax is entered.'
                : 'Output GST ledger is required when tax is entered.');
        }
        $lines[] = $this->taxLine($gst, $explicit, $isInput);
        return array('tax_total' => $explicit, 'lines' => $lines);
    }

    protected function taxLine(array $ledger, $amount, $isInput): array
    {
        if ($isInput) {
            return $this->line((int) $ledger['id'], (string) $ledger['account_name'], $amount, 0);
        }
        return $this->line((int) $ledger['id'], (string) $ledger['account_name'], 0, $amount);
    }

    protected function resolveParty(int $companyId, array $row, $expectedType): array
    {
        $sub = new FinanceSubLedgerService($this->db);
        $subId = (int) ($row['subledger_id'] ?? 0);
        $party = $subId > 0 ? $sub->findById($companyId, $subId) : null;
        if (!$party && !empty($row['party_name'])) {
            $party = $sub->findByName($companyId, (string) $row['party_name'], $expectedType);
        }
        if ($party && (int) $party['control_account_id'] > 0) {
            $control = $this->requireLedger($companyId, (int) $party['control_account_id'], 'Party control ledger is missing.');
            return array(
                'account_id' => (int) $control['id'],
                'account_name' => (string) $control['account_name'],
                'display_name' => (string) $party['subledger_name'],
                'subledger_id' => (int) $party['id'],
            );
        }
        $ledgerId = (int) ($row['account_id'] ?? ($row['party_account_id'] ?? 0));
        if ($ledgerId > 0) {
            $ledger = $this->requireLedger($companyId, $ledgerId, 'Select the party ledger.');
            return array(
                'account_id' => (int) $ledger['id'],
                'account_name' => (string) $ledger['account_name'],
                'display_name' => (string) $ledger['account_name'],
                'subledger_id' => 0,
            );
        }
        throw new RuntimeException('Select a party (sub-ledger) or create one with Alt+C.');
    }

    protected function requireLedger(int $companyId, int $id, $message): array
    {
        if ($id <= 0) {
            throw new RuntimeException($message);
        }
        $row = $this->db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->get(1)
            ->getRowArray();
        if (!$row) {
            throw new RuntimeException($message);
        }
        return $row;
    }

    protected function assertCashBank(array $ledger, $message): void
    {
        $type = strtolower((string) ($ledger['account_type'] ?? ''));
        $role = strtolower((string) ($ledger['ledger_role'] ?? ''));
        $group = strtolower((string) ($ledger['parent_account'] ?? ''));
        $name = strtolower((string) ($ledger['account_name'] ?? ''));
        $ok = in_array($type, array('bank', 'cash', 'cash_bank'), true)
            || in_array($role, array('bank', 'cash'), true)
            || strpos($group, 'bank') !== false
            || strpos($group, 'cash') !== false
            || strpos($name, 'bank') !== false
            || strpos($name, 'cash') !== false;
        if (!$ok) {
            throw new RuntimeException($message);
        }
    }

    protected function findNamedLedger(int $companyId, array $names, $parentGroup = '')
    {
        $found = $this->findLedgerByNames($companyId, $names);
        if ($found) {
            return $found;
        }
        $parentGroup = trim((string) $parentGroup);
        if ($parentGroup === '' || !$this->db->tableExists('finance_gl_accounts')) {
            return null;
        }
        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('parent_account', $parentGroup);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }
        return $builder->orderBy('id', 'ASC')->get(1)->getRowArray();
    }

    protected function findLedgerByRoleOrName(int $companyId, $role, array $names)
    {
        if ($this->db->fieldExists('ledger_role', 'finance_gl_accounts')) {
            $row = $this->db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('ledger_role', $role)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if ($row) {
                return $row;
            }
        }
        return $this->findLedgerByNames($companyId, $names);
    }

    protected function findLedgerByNames(int $companyId, array $names)
    {
        foreach ($names as $name) {
            $row = $this->db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('account_name', $name)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if ($row) {
                return $row;
            }
        }
        return null;
    }

    protected function line($accountId, $accountName, $debit, $credit, $displayName = '', $subledgerId = 0, $subledgerType = ''): array
    {
        return array(
            'account_id' => (int) $accountId,
            'account_name' => (string) $accountName,
            'display_name' => $displayName !== '' ? (string) $displayName : (string) $accountName,
            'debit' => round((float) $debit, 2),
            'credit' => round((float) $credit, 2),
            'description' => $displayName !== '' ? (string) $displayName : (string) $accountName,
            'subledger_id' => $subledgerId > 0 ? (int) $subledgerId : null,
            'subledger_type' => $subledgerType !== '' ? (string) $subledgerType : null,
        );
    }
}
