<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceStore;
use App\Services\Finance\Reports\ReportService;

class DashboardService
{
    /** @var FinanceStore */
    protected $store;
    /** @var ReportService */
    protected $reports;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
        $this->reports = new ReportService($this->store);
    }

    public function home(array $context)
    {
        list($from, $to) = $this->reports->range($context);
        $pl = $this->reports->profitAndLoss($context, $from, $to);
        $cash = $this->reports->cashFlow($context, $from, $to);
        $receivable = $this->sumOutstanding($context, 'customer');
        $payable = $this->sumOutstanding($context, 'supplier');
        $pending = $this->store->one(
            'SELECT COUNT(*) AS c FROM fin_posting_requests WHERE company_id = ? AND status <> ?',
            'is',
            array((int) $context['company_id'], 'posted')
        );
        $approvals = $this->store->one(
            'SELECT COUNT(*) AS c FROM fin_approvals WHERE company_id = ? AND status = ?',
            'is',
            array((int) $context['company_id'], 'pending')
        );
        return array(
            'from' => $from,
            'to' => $to,
            'revenue' => $pl['income'],
            'expenses' => $pl['expense'],
            'gross_profit' => $pl['gross_profit'],
            'net_profit' => $pl['net_profit'],
            'cash' => $cash['closing'],
            'cash_flow' => array(
                'opening' => $cash['opening'],
                'inflows' => $cash['inflows'],
                'outflows' => $cash['outflows'],
                'closing' => $cash['closing'],
            ),
            'collections' => $this->reports->collections($context, $from, $to),
            'receivables' => $receivable['open'],
            'payables' => $payable['open'],
            'overdue_receivables' => $receivable['overdue'],
            'overdue_payables' => $payable['overdue'],
            'purchases' => $this->groupMovement($context, 'PURCHASE_ACCOUNTS'),
            'gst_liability' => $this->gstLiability($context, $from, $to),
            'budget' => $this->budgetPosition($context),
            'pending_posting' => (int) ($pending['c'] ?? 0),
            'pending_approvals' => (int) ($approvals['c'] ?? 0),
            'recent' => $this->reports->book($context, 'day', $from, $to),
            'posted_count' => $this->postedCount($context, $from, $to),
            'steps' => $this->setupSteps($context),
            'empty' => Money::isZero($pl['income']) && Money::isZero($pl['expense']) && (int) ($pending['c'] ?? 0) === 0,
        );
    }

    public function finance(array $context)
    {
        $home = $this->home($context);
        return array(
            'sales' => $home['revenue'],
            'purchases' => $home['purchases'],
            'expenses' => $home['expenses'],
            'collections' => $home['collections'],
            'profit' => $home['net_profit'],
            'outstanding_bills' => $home['payables'],
            'pending_approvals' => $home['pending_approvals'],
            'cash_flow' => $home['cash_flow'],
            'posted_count' => $home['posted_count'],
            'steps' => $home['steps'],
        );
    }

    protected function sumOutstanding(array $context, $kind)
    {
        $rows = $this->reports->outstanding($context, $kind);
        $open = '0.00';
        $overdue = '0.00';
        foreach ($rows as $row) {
            $open = Money::add($open, $row['amount']);
            if ($row['bucket'] !== 'current') {
                $overdue = Money::add($overdue, $row['amount']);
            }
        }
        return array('open' => $open, 'overdue' => $overdue);
    }

    protected function groupMovement(array $context, $code)
    {
        list($from, $to) = $this->reports->range($context);
        $branch = $this->branchClause($context, 'e.branch_id');
        $row = $this->store->one(
            'SELECT COALESCE(SUM(e.debit),0) AS debit, COALESCE(SUM(e.credit),0) AS credit
             FROM fin_gl_entries e
             INNER JOIN fin_groups g ON g.id = e.group_id
             WHERE e.company_id = ? AND g.system_code = ? AND e.entry_date >= ? AND e.entry_date <= ?' . $branch[0],
            'isss' . $branch[1],
            array_merge(array((int) $context['company_id'], $code, $from, $to), $branch[2])
        );
        return Money::sub(Money::norm($row['debit'] ?? '0'), Money::norm($row['credit'] ?? '0'));
    }

    protected function gstLiability(array $context, $from, $to)
    {
        $branch = $this->branchClause($context, 'branch_id');
        $row = $this->store->one(
            'SELECT
                COALESCE(SUM(CASE WHEN tax_head LIKE ? THEN tax_amount ELSE 0 END), 0) AS output_tax,
                COALESCE(SUM(CASE WHEN tax_head LIKE ? THEN tax_amount ELSE 0 END), 0) AS input_tax
             FROM fin_tax_entries WHERE company_id = ? AND entry_date >= ? AND entry_date <= ?' . $branch[0],
            'ssiss' . $branch[1],
            array_merge(array('output%', 'input%', (int) $context['company_id'], $from, $to), $branch[2])
        );
        $net = Money::sub(Money::norm($row['output_tax'] ?? '0'), Money::norm($row['input_tax'] ?? '0'));
        return array(
            'output' => Money::norm($row['output_tax'] ?? '0'),
            'input' => Money::norm($row['input_tax'] ?? '0'),
            'net' => $net,
        );
    }

    protected function budgetPosition(array $context)
    {
        $yearId = (int) ($context['financial_year_id'] ?? 0);
        if ($yearId > 0) {
            $row = $this->store->one(
                'SELECT COALESCE(SUM(amount), 0) AS amount FROM fin_budgets WHERE company_id = ? AND status = ? AND financial_year_id = ?',
                'isi',
                array((int) $context['company_id'], 'active', $yearId)
            );
        } else {
            $row = $this->store->one(
                'SELECT COALESCE(SUM(amount), 0) AS amount FROM fin_budgets WHERE company_id = ? AND status = ?',
                'is',
                array((int) $context['company_id'], 'active')
            );
        }
        $planned = Money::norm($row['amount'] ?? '0');
        list($from, $to) = $this->reports->range($context);
        $pl = $this->reports->profitAndLoss($context, $from, $to);
        return array(
            'planned' => $planned,
            'actual' => $pl['expense'],
            'variance' => Money::sub($planned, $pl['expense']),
        );
    }

    protected function postedCount(array $context, $from, $to)
    {
        $branch = $this->branchClause($context, 'branch_id');
        $row = $this->store->one(
            'SELECT COUNT(*) AS c FROM fin_vouchers WHERE company_id = ? AND status = ? AND voucher_date >= ? AND voucher_date <= ?' . $branch[0],
            'isss' . $branch[1],
            array_merge(array((int) $context['company_id'], 'posted', $from, $to), $branch[2])
        );
        return (int) ($row['c'] ?? 0);
    }

    protected function setupSteps(array $context)
    {
        $companyId = (int) $context['company_id'];
        $groups = $this->countOf('SELECT COUNT(*) AS c FROM fin_groups WHERE company_id = ?', 'i', array($companyId));
        $ledgers = $this->countOf('SELECT COUNT(*) AS c FROM fin_ledgers WHERE company_id = ?', 'i', array($companyId));
        $banks = $this->countOf(
            'SELECT COUNT(*) AS c FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id WHERE l.company_id = ? AND g.system_code IN (?, ?)',
            'iss',
            array($companyId, 'BANK_ACCOUNTS', 'CASH_IN_HAND')
        );
        $customers = $this->countOf(
            'SELECT COUNT(*) AS c FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id WHERE l.company_id = ? AND g.system_code = ?',
            'is',
            array($companyId, 'SUNDRY_DEBTORS')
        );
        $vendors = $this->countOf(
            'SELECT COUNT(*) AS c FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id WHERE l.company_id = ? AND g.system_code = ?',
            'is',
            array($companyId, 'SUNDRY_CREDITORS')
        );
        $items = $this->countOf('SELECT COUNT(*) AS c FROM fin_stock_items WHERE company_id = ?', 'i', array($companyId));
        $rates = $this->countOf('SELECT COUNT(*) AS c FROM fin_tax_rates WHERE company_id = ?', 'i', array($companyId));
        $years = $this->countOf('SELECT COUNT(*) AS c FROM fin_financial_years WHERE company_id = ?', 'i', array($companyId));
        $opening = $this->countOf('SELECT COUNT(*) AS c FROM fin_ledgers WHERE company_id = ? AND opening_balance <> 0', 'i', array($companyId));
        $posted = $this->countOf('SELECT COUNT(*) AS c FROM fin_vouchers WHERE company_id = ? AND status = ?', 'is', array($companyId, 'posted'));
        return array(
            array('label' => 'Configure organization and accounting', 'done' => $groups >= 28, 'hash' => 'accounting/groups'),
            array('label' => 'Configure the financial year', 'done' => $years > 0, 'hash' => 'accounting/closing'),
            array('label' => 'Verify accounting groups and ledgers', 'done' => $groups >= 28 && $ledgers > 0, 'hash' => 'accounting/ledgers'),
            array('label' => 'Add bank and cash accounts', 'done' => $banks > 0, 'hash' => 'finance/banking'),
            array('label' => 'Add customers and vendors', 'done' => $customers > 0 && $vendors > 0, 'hash' => 'finance/customers'),
            array('label' => 'Configure items and tax', 'done' => $items > 0 && $rates > 0, 'hash' => 'finance/items'),
            array('label' => 'Record opening balances', 'done' => $opening > 0, 'hash' => 'accounting/ledgers'),
            array('label' => 'Create the first transaction', 'done' => $posted > 0, 'hash' => 'accounting/vouchers'),
        );
    }

    protected function countOf($sql, $types, array $params)
    {
        $row = $this->store->one($sql, $types, $params);
        return (int) ($row['c'] ?? 0);
    }

    protected function branchClause(array $context, $column)
    {
        $active = trim((string) ($context['active_branch_id'] ?? ''));
        if ($active !== '') {
            return array(' AND ' . $column . ' = ?', 's', array($active));
        }
        if ((string) ($context['branch_scope'] ?? 'all') !== 'all') {
            $allowed = isset($context['authorized_branches'][0]) ? (string) $context['authorized_branches'][0] : '';
            return array(' AND ' . $column . ' = ?', 's', array($allowed));
        }
        return array('', '', array());
    }
}
