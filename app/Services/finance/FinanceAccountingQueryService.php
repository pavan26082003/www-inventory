<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Day Book, Ledger Vouchers, Go To search, Chart of Accounts listing.
 * PHP 7.4.33 compatible.
 */
class FinanceAccountingQueryService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function dayBook(int $companyId, $date = ''): array
    {
        $date = trim((string) $date);
        if ($date === '') {
            $date = date('Y-m-d');
        }
        if (!$this->db->tableExists('finance_vouchers')) {
            return array('date' => $date, 'rows' => array());
        }
        $builder = $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('voucher_date', $date);
        if ($this->db->fieldExists('deleted_at', 'finance_vouchers')) {
            $builder->where('deleted_at', null);
        }
        $rows = $builder->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                'voucher_type' => (string) ($row['voucher_type'] ?? ''),
                'particulars' => (string) ($row['party_name'] ?? ($row['narration'] ?? '')),
                'debit' => round((float) ($row['total_debit'] ?? 0), 2),
                'credit' => round((float) ($row['total_credit'] ?? 0), 2),
                'status' => (string) ($row['status'] ?? ''),
            );
        }
        return array('date' => $date, 'rows' => $out);
    }

    public function ledgerVouchers(int $companyId, int $accountId, $from = '', $to = '', int $subledgerId = 0): array
    {
        $from = trim((string) $from);
        $to = trim((string) $to);
        if ($from === '') {
            $from = date('Y-04-01');
        }
        if ($to === '') {
            $to = date('Y-m-d');
        }
        $account = $this->db->table('finance_gl_accounts')->where('company_id', $companyId)->where('id', $accountId)->get(1)->getRowArray();
        $rows = array();
        $running = 0.0;
        if ($this->db->tableExists('finance_gl_ledger_entries') && $accountId > 0) {
            $builder = $this->db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('account_id', $accountId)
                ->where('ledger_date >=', $from)
                ->where('ledger_date <=', $to);
            if ($this->db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
                $builder->where('deleted_at', null);
            }
            if ($subledgerId > 0 && $this->db->fieldExists('subledger_id', 'finance_gl_ledger_entries')) {
                $builder->where('subledger_id', $subledgerId);
            }
            $entries = $builder->orderBy('ledger_date', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($entries as $entry) {
                $debit = round((float) ($entry['debit'] ?? 0), 2);
                $credit = round((float) ($entry['credit'] ?? 0), 2);
                $running += $debit - $credit;
                $side = $running >= 0 ? 'Dr' : 'Cr';
                $rows[] = array(
                    'id' => (int) ($entry['id'] ?? 0),
                    'date' => (string) ($entry['ledger_date'] ?? ''),
                    'voucher_id' => (int) ($entry['voucher_id'] ?? 0),
                    'voucher_no' => (string) ($entry['voucher_no'] ?? ''),
                    'particulars' => (string) ($entry['particulars'] ?? ''),
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => round(abs($running), 2),
                    'balance_side' => $side,
                );
            }
        }
        return array(
            'account_id' => $accountId,
            'account_name' => (string) ($account['account_name'] ?? ''),
            'from' => $from,
            'to' => $to,
            'closing' => round(abs($running), 2),
            'closing_side' => $running >= 0 ? 'Dr' : 'Cr',
            'rows' => $rows,
        );
    }

    public function chartOfAccounts(int $companyId): array
    {
        $groups = (new FinanceTallyGroupSeedService($this->db))->listGroups($companyId);
        $ledgers = array();
        if ($this->db->tableExists('finance_gl_accounts')) {
            $builder = $this->db->table('finance_gl_accounts')->where('company_id', $companyId);
            if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
                $builder->where('deleted_at', null);
            }
            foreach ($builder->orderBy('account_name', 'ASC')->get()->getResultArray() as $row) {
                $opening = round((float) ($row['opening_balance'] ?? 0), 2);
                $ledgers[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'account_name' => (string) ($row['account_name'] ?? ''),
                    'under' => (string) ($row['parent_account'] ?? ''),
                    'account_type' => (string) ($row['account_type'] ?? ''),
                    'ledger_role' => (string) ($row['ledger_role'] ?? ''),
                    'opening' => abs($opening),
                    'opening_side' => $opening < 0 ? 'Cr' : 'Dr',
                    'current_balance' => abs($opening),
                    'current_side' => $opening < 0 ? 'Cr' : 'Dr',
                    'is_cash_bank' => $this->isCashBank($row) ? 1 : 0,
                );
            }
        }
        $subledgers = (new FinanceSubLedgerService($this->db))->listForCompany($companyId);
        return array(
            'counts' => array(
                'groups' => count($groups),
                'ledgers' => count($ledgers),
                'subledgers' => count($subledgers),
                'voucher_types' => 8,
            ),
            'groups' => $groups,
            'ledgers' => $ledgers,
            'subledgers' => $subledgers,
        );
    }

    public function search(int $companyId, $q): array
    {
        $q = trim((string) $q);
        $masters = array();
        $transactions = array();
        $reports = array();
        if ($q === '') {
            return array('masters' => $masters, 'transactions' => $transactions, 'reports' => $reports);
        }

        if ($this->db->tableExists('finance_gl_accounts')) {
            $builder = $this->db->table('finance_gl_accounts')->where('company_id', $companyId)->like('account_name', $q);
            if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
                $builder->where('deleted_at', null);
            }
            foreach ($builder->limit(8)->get()->getResultArray() as $row) {
                $masters[] = array(
                    'kind' => 'ledger',
                    'id' => (int) $row['id'],
                    'label' => (string) $row['account_name'],
                    'meta' => (string) ($row['parent_account'] ?? 'Ledger'),
                );
            }
        }
        foreach ((new FinanceSubLedgerService($this->db))->listForCompany($companyId, '', $q) as $row) {
            $masters[] = array(
                'kind' => 'subledger',
                'id' => (int) $row['id'],
                'label' => (string) $row['subledger_name'],
                'meta' => ucfirst((string) $row['subledger_type']) . ' / ' . (string) $row['control_account_name'],
                'subledger_type' => $row['subledger_type'],
                'control_account_id' => $row['control_account_id'],
            );
            if (count($masters) >= 16) {
                break;
            }
        }

        if ($this->db->tableExists('finance_vouchers')) {
            $builder = $this->db->table('finance_vouchers')->where('company_id', $companyId)
                ->groupStart()
                ->like('voucher_no', $q)
                ->orLike('party_name', $q)
                ->orLike('narration', $q)
                ->groupEnd();
            foreach ($builder->orderBy('id', 'DESC')->limit(8)->get()->getResultArray() as $row) {
                $transactions[] = array(
                    'kind' => 'voucher',
                    'id' => (int) $row['id'],
                    'label' => (string) $row['voucher_no'],
                    'meta' => ucfirst((string) $row['voucher_type']) . ' · ₹' . number_format((float) ($row['total_debit'] ?? 0), 2),
                    'voucher_type' => (string) $row['voucher_type'],
                );
            }
        }

        $reports[] = array('kind' => 'report', 'key' => 'ledger', 'label' => $q . ' Ledger', 'meta' => 'Ledger Vouchers');
        $reports[] = array('kind' => 'report', 'key' => 'bills_payable', 'label' => $q . ' Outstanding Bills', 'meta' => 'Bills Payable / Receivable');
        return array('masters' => $masters, 'transactions' => $transactions, 'reports' => $reports);
    }

    public function ledgersByContext(int $companyId, $context = 'all'): array
    {
        $chart = $this->chartOfAccounts($companyId);
        $ledgers = $chart['ledgers'];
        $context = strtolower(trim((string) $context));
        if ($context === 'cash_bank') {
            return array_values(array_filter($ledgers, function ($row) {
                return !empty($row['is_cash_bank']);
            }));
        }
        if ($context === 'expense') {
            return array_values(array_filter($ledgers, function ($row) {
                return strtolower((string) $row['account_type']) === 'expense';
            }));
        }
        return $ledgers;
    }

    protected function isCashBank(array $row): bool
    {
        $type = strtolower((string) ($row['account_type'] ?? ''));
        $role = strtolower((string) ($row['ledger_role'] ?? ''));
        $group = strtolower((string) ($row['parent_account'] ?? ''));
        $name = strtolower((string) ($row['account_name'] ?? ''));
        return in_array($type, array('bank', 'cash', 'cash_bank'), true)
            || in_array($role, array('bank', 'cash'), true)
            || strpos($group, 'bank') !== false
            || strpos($group, 'cash') !== false
            || strpos($name, 'bank') !== false
            || strpos($name, 'cash') !== false;
    }

    public function voucherRegister(int $companyId, array $filters = array()): array
    {
        if (!$this->db->tableExists('finance_vouchers')) {
            return array('rows' => array(), 'total' => 0);
        }
        $builder = $this->db->table('finance_vouchers')->where('company_id', $companyId);
        if ($this->db->fieldExists('deleted_at', 'finance_vouchers')) {
            $builder->where('deleted_at', null);
        }
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $status);
        }
        $type = strtolower(trim((string) ($filters['voucher_type'] ?? ($filters['type'] ?? 'all'))));
        if ($type !== '' && $type !== 'all') {
            $builder->where('voucher_type', $type);
        }
        $search = trim((string) ($filters['search'] ?? ($filters['q'] ?? '')));
        if ($search !== '') {
            $builder->groupStart()
                ->like('voucher_no', $search)
                ->orLike('party_name', $search)
                ->orLike('narration', $search)
                ->orLike('reference_no', $search)
                ->orLike('amount', $search)
                ->groupEnd();
        }
        $from = trim((string) ($filters['from'] ?? ($filters['date_from'] ?? '')));
        $to = trim((string) ($filters['to'] ?? ($filters['date_to'] ?? '')));
        if ($from !== '') {
            $builder->where('voucher_date >=', $from);
        }
        if ($to !== '') {
            $builder->where('voucher_date <=', $to);
        }
        $limit = (int) ($filters['limit'] ?? 200);
        if ($limit <= 0 || $limit > 500) {
            $limit = 200;
        }
        $rows = $builder->orderBy('voucher_date', 'DESC')->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->presentRegisterRow($row);
        }
        return array('rows' => $out, 'total' => count($out));
    }

    public function pendingApprovals(int $companyId): array
    {
        if (!$this->db->tableExists('finance_vouchers')) {
            return array('rows' => array());
        }
        $builder = $this->db->table('finance_vouchers')->where('company_id', $companyId);
        if ($this->db->fieldExists('deleted_at', 'finance_vouchers')) {
            $builder->where('deleted_at', null);
        }
        $builder->groupStart()
            ->where('status', 'pending_approval')
            ->orGroupStart()
                ->where('status', 'draft')
                ->groupStart()
                    ->whereNotIn('source_module', array('accounting-workspace', 'finance', 'manual', ''))
                    ->orWhere('source_type', 'posting_request')
                    ->orWhere('source_type', 'finance_posting_request')
                ->groupEnd()
            ->groupEnd()
        ->groupEnd();
        $rows = $builder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->presentRegisterRow($row);
        }
        return array('rows' => $out);
    }

    protected function presentRegisterRow(array $row): array
    {
        $amount = (float) ($row['amount'] ?? 0);
        if ($amount <= 0) {
            $amount = max((float) ($row['total_debit'] ?? 0), (float) ($row['total_credit'] ?? 0));
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'voucher_no' => (string) ($row['voucher_no'] ?? ''),
            'voucher_date' => (string) ($row['voucher_date'] ?? ''),
            'voucher_type' => (string) ($row['voucher_type'] ?? ''),
            'particulars' => (string) ($row['party_name'] ?? ($row['narration'] ?? '')),
            'amount' => round($amount, 2),
            'status' => (string) ($row['status'] ?? 'draft'),
            'source_module' => (string) ($row['source_module'] ?? ''),
            'source_type' => (string) ($row['source_type'] ?? ''),
            'source_id' => (int) ($row['source_id'] ?? 0),
            'reference_no' => (string) ($row['reference_no'] ?? ''),
            'narration' => (string) ($row['narration'] ?? ''),
            'created_by' => (int) ($row['created_by'] ?? 0),
            'approved_by' => (int) ($row['approved_by'] ?? 0),
            'posted_by' => (int) ($row['posted_by'] ?? 0),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'approved_at' => (string) ($row['approved_at'] ?? ''),
            'posted_at' => (string) ($row['posted_at'] ?? ''),
        );
    }
}
