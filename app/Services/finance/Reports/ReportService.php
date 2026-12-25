<?php

namespace App\Services\Finance\Reports;

use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;

/**
 * Statements are calculated from posted general-ledger rows and opening balances.
 */
class ReportService
{
    /** @var FinanceStore */
    protected $store;
    /** @var CompanyModel */
    protected $companies;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
        $this->companies = new CompanyModel($this->store);
    }

    public function trialBalance(array $context, $from, $to)
    {
        $rows = $this->ledgerMovements($context, $from, $to);
        $debit = '0.00';
        $credit = '0.00';
        $out = array();
        foreach ($rows as $row) {
            $pair = $this->netSides($row);
            if (Money::isZero($pair['debit']) && Money::isZero($pair['credit'])) {
                continue;
            }
            $debit = Money::add($debit, $pair['debit']);
            $credit = Money::add($credit, $pair['credit']);
            $out[] = array(
                'ledger_id' => (int) $row['id'],
                'group_id' => (int) $row['group_id'],
                'name' => (string) $row['name'],
                'group_name' => (string) $row['group_name'],
                'debit' => $pair['debit'],
                'credit' => $pair['credit'],
            );
        }
        return array(
            'from' => $from,
            'to' => $to,
            'rows' => $out,
            'total_debit' => $debit,
            'total_credit' => $credit,
            'balanced' => Money::cmp($debit, $credit) === 0,
        );
    }

    public function profitAndLoss(array $context, $from, $to)
    {
        $rows = $this->ledgerMovements($context, $from, $to, 'profit_loss');
        $income = '0.00';
        $expense = '0.00';
        $grossIncome = '0.00';
        $grossExpense = '0.00';
        $groups = array();
        foreach ($rows as $row) {
            $movement = Money::sub($row['period_credit'], $row['period_debit']);
            $isIncome = (string) $row['nature'] === 'credit';
            $amount = $isIncome ? $movement : Money::sub('0.00', $movement);
            if (Money::isZero($amount)) {
                continue;
            }
            if ($isIncome) {
                $income = Money::add($income, $amount);
                if ((int) $row['affects_gross'] === 1) {
                    $grossIncome = Money::add($grossIncome, $amount);
                }
            } else {
                $expense = Money::add($expense, $amount);
                if ((int) $row['affects_gross'] === 1) {
                    $grossExpense = Money::add($grossExpense, $amount);
                }
            }
            $key = (int) $row['group_id'];
            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'group_id' => $key,
                    'name' => (string) $row['group_name'],
                    'amount' => '0.00',
                    'side' => $isIncome ? 'income' : 'expense',
                    'affects_gross' => (int) $row['affects_gross'],
                );
            }
            $groups[$key]['amount'] = Money::add($groups[$key]['amount'], $amount);
        }
        $gross = Money::sub($grossIncome, $grossExpense);
        $net = Money::sub($income, $expense);
        return array(
            'from' => $from,
            'to' => $to,
            'groups' => array_values($groups),
            'gross_profit' => $gross,
            'net_profit' => $net,
            'income' => $income,
            'expense' => $expense,
        );
    }

    public function balanceSheet(array $context, $from, $to)
    {
        $profit = $this->profitAndLoss($context, $from, $to);
        $rows = $this->ledgerMovements($context, $from, $to, 'balance_sheet');
        $assets = '0.00';
        $liabilities = '0.00';
        $groups = array();
        foreach ($rows as $row) {
            $dr = Money::add($row['open_debit'], $row['period_debit']);
            $cr = Money::add($row['open_credit'], $row['period_credit']);
            $netDebit = Money::sub($dr, $cr);
            $nature = (string) $row['nature'];
            if ($nature === 'debit') {
                $side = Money::cmp($netDebit, '0') >= 0 ? 'asset' : 'liability';
                $amount = Money::abs($netDebit);
            } else {
                $side = Money::cmp($netDebit, '0') <= 0 ? 'liability' : 'asset';
                $amount = Money::abs($netDebit);
            }
            if (Money::isZero($amount)) {
                continue;
            }
            if ($side === 'asset') {
                $assets = Money::add($assets, $amount);
            } else {
                $liabilities = Money::add($liabilities, $amount);
            }
            $key = (int) $row['group_id'] . ':' . $side;
            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'group_id' => (int) $row['group_id'],
                    'name' => (string) $row['group_name'],
                    'side' => $side,
                    'amount' => '0.00',
                );
            }
            $groups[$key]['amount'] = Money::add($groups[$key]['amount'], $amount);
        }
        $net = $profit['net_profit'];
        if (Money::cmp($net, '0') >= 0) {
            $liabilities = Money::add($liabilities, $net);
            $groups[] = array('group_id' => 0, 'name' => 'Net Profit', 'side' => 'liability', 'amount' => $net);
        } else {
            $loss = Money::abs($net);
            $liabilities = Money::sub($liabilities, $loss);
            $groups[] = array('group_id' => 0, 'name' => 'Net Loss', 'side' => 'equity_deduction', 'amount' => $loss);
        }
        return array(
            'from' => $from,
            'to' => $to,
            'groups' => array_values($groups),
            'assets' => $assets,
            'liabilities' => $liabilities,
            'net_profit' => $net,
            'balanced' => Money::cmp($assets, $liabilities) === 0,
        );
    }

    public function cashFlow(array $context, $from, $to)
    {
        $companyId = (int) $context['company_id'];
        $branchSql = $this->branchSql($context, 'e.branch_id');
        $rows = $this->store->all(
            'SELECT v.base_type, e.debit, e.credit, l.name AS ledger_name, g.system_code
             FROM fin_gl_entries e
             INNER JOIN fin_vouchers v ON v.id = e.voucher_id
             INNER JOIN fin_ledgers l ON l.id = e.ledger_id
             INNER JOIN fin_groups g ON g.id = e.group_id
             WHERE e.company_id = ? AND e.entry_date >= ? AND e.entry_date <= ?
               AND g.system_code IN (\'CASH_IN_HAND\', \'BANK_ACCOUNTS\')' . $branchSql['sql'],
            'iss' . $branchSql['types'],
            array_merge(array($companyId, $from, $to), $branchSql['params'])
        );
        $inflow = '0.00';
        $outflow = '0.00';
        $transfers = '0.00';
        foreach ($rows as $row) {
            $delta = Money::sub($row['debit'], $row['credit']);
            if ((string) $row['base_type'] === 'contra') {
                $transfers = Money::add($transfers, Money::abs($delta));
                continue;
            }
            if (Money::cmp($delta, '0') > 0) {
                $inflow = Money::add($inflow, $delta);
            } else {
                $outflow = Money::add($outflow, Money::abs($delta));
            }
        }
        $opening = $this->cashOpening($context);
        $closing = Money::sub(Money::add($opening, $inflow), $outflow);
        return array(
            'from' => $from,
            'to' => $to,
            'opening' => $opening,
            'inflows' => $inflow,
            'outflows' => $outflow,
            'transfers' => $transfers,
            'closing' => $closing,
        );
    }

    public function collections(array $context, $from, $to)
    {
        $branchSql = $this->branchSql($context, 'e.branch_id');
        $row = $this->store->one(
            'SELECT COALESCE(SUM(e.debit), 0) AS amount
             FROM fin_gl_entries e
             INNER JOIN fin_vouchers v ON v.id = e.voucher_id
             INNER JOIN fin_groups g ON g.id = e.group_id
             WHERE e.company_id = ? AND v.base_type = ? AND v.status = ?
               AND e.entry_date >= ? AND e.entry_date <= ?
               AND g.system_code IN (\'CASH_IN_HAND\', \'BANK_ACCOUNTS\')' . $branchSql['sql'],
            'issss' . $branchSql['types'],
            array_merge(array((int) $context['company_id'], 'receipt', 'posted', $from, $to), $branchSql['params'])
        );
        return Money::norm($row['amount'] ?? '0');
    }

    public function book(array $context, $kind, $from, $to)
    {
        $companyId = (int) $context['company_id'];
        $branchSql = $this->branchSql($context, 'v.branch_id');
        $sql = 'SELECT v.id, v.voucher_date, v.voucher_number, v.base_type, v.narration, v.total_debit, t.name AS voucher_type
                FROM fin_vouchers v
                INNER JOIN fin_voucher_types t ON t.id = v.voucher_type_id
                WHERE v.company_id = ? AND v.status = ? AND v.voucher_date >= ? AND v.voucher_date <= ?' . $branchSql['sql'];
        $types = 'isss' . $branchSql['types'];
        $params = array_merge(array($companyId, 'posted', $from, $to), $branchSql['params']);
        if ($kind === 'cash' || $kind === 'bank') {
            $code = $kind === 'cash' ? 'CASH_IN_HAND' : 'BANK_ACCOUNTS';
            $sql .= ' AND EXISTS (SELECT 1 FROM fin_gl_entries e INNER JOIN fin_groups g ON g.id = e.group_id WHERE e.voucher_id = v.id AND g.system_code = ?)';
            $types .= 's';
            $params[] = $code;
        }
        $sql .= ' ORDER BY v.voucher_date ASC, v.id ASC';
        return $this->store->all($sql, $types, $params);
    }

    public function ledgerVouchers(array $context, $ledgerId, $from, $to)
    {
        $companyId = (int) $context['company_id'];
        $branchSql = $this->branchSql($context, 'e.branch_id');
        return $this->store->all(
            'SELECT e.voucher_id, e.entry_date, v.voucher_number, v.base_type, e.debit, e.credit, v.narration
             FROM fin_gl_entries e
             INNER JOIN fin_vouchers v ON v.id = e.voucher_id
             WHERE e.company_id = ? AND e.ledger_id = ? AND e.entry_date >= ? AND e.entry_date <= ?' . $branchSql['sql'] . '
             ORDER BY e.entry_date ASC, e.id ASC',
            'iiss' . $branchSql['types'],
            array_merge(array($companyId, (int) $ledgerId, $from, $to), $branchSql['params'])
        );
    }

    public function outstanding(array $context, $partyKind)
    {
        $code = $partyKind === 'supplier' ? 'SUNDRY_CREDITORS' : 'SUNDRY_DEBTORS';
        $companyId = (int) $context['company_id'];
        $rows = $this->store->all(
            'SELECT l.id AS ledger_id, l.name, b.ref_name, MIN(b.due_date) AS due_date,
                    SUM(b.debit_amount) AS debit_amount, SUM(b.credit_amount) AS credit_amount
             FROM fin_bill_refs b
             INNER JOIN fin_ledgers l ON l.id = b.ledger_id
             INNER JOIN fin_groups g ON g.id = l.group_id
             WHERE b.company_id = ? AND g.system_code = ?
             GROUP BY l.id, l.name, b.ref_name
             ORDER BY l.name ASC',
            'is',
            array($companyId, $code)
        );
        $out = array();
        $today = date('Y-m-d');
        foreach ($rows as $row) {
            $balance = $partyKind === 'supplier'
                ? Money::sub($row['credit_amount'], $row['debit_amount'])
                : Money::sub($row['debit_amount'], $row['credit_amount']);
            if (Money::cmp($balance, '0') <= 0) {
                continue;
            }
            $due = (string) ($row['due_date'] ?? '');
            $bucket = 'current';
            if ($due !== '' && $due < $today) {
                $days = (int) ((strtotime($today) - strtotime($due)) / 86400);
                if ($days <= 30) {
                    $bucket = '1-30';
                } elseif ($days <= 60) {
                    $bucket = '31-60';
                } elseif ($days <= 90) {
                    $bucket = '61-90';
                } else {
                    $bucket = '90+';
                }
            }
            $out[] = array(
                'ledger_id' => (int) $row['ledger_id'],
                'name' => (string) $row['name'],
                'ref_name' => (string) $row['ref_name'],
                'due_date' => $due,
                'amount' => $balance,
                'bucket' => $bucket,
            );
        }
        return $out;
    }

    public function stockSummary(array $context)
    {
        return $this->store->all(
            'SELECT i.id, i.name, i.sku, i.hsn, i.sales_rate, i.item_role, i.status, m.balance_qty, m.balance_value
             FROM fin_stock_items i
             LEFT JOIN fin_stock_movements m ON m.id = (
                SELECT mm.id FROM fin_stock_movements mm WHERE mm.company_id = i.company_id AND mm.stock_item_id = i.id ORDER BY mm.id DESC LIMIT 1
             )
             WHERE i.company_id = ? AND i.status = ?
             ORDER BY i.name ASC',
            'is',
            array((int) $context['company_id'], 'active')
        );
    }

    public function range(array $context)
    {
        $yearId = (int) ($context['financial_year_id'] ?? 0);
        $year = null;
        if ($yearId > 0) {
            $year = $this->store->one(
                'SELECT * FROM fin_financial_years WHERE company_id = ? AND id = ? LIMIT 1',
                'ii',
                array((int) $context['company_id'], $yearId)
            );
        }
        if (!$year) {
            $year = $this->companies->currentYear((int) $context['company_id']);
        }
        if (!$year) {
            throw new FinanceException('Open a financial year before running reports.', 409);
        }
        return array((string) $year['start_date'], (string) $year['end_date'], $year);
    }

    protected function ledgerMovements(array $context, $from, $to, $statement = '')
    {
        $companyId = (int) $context['company_id'];
        $branchSql = $this->branchSql($context, 'e.branch_id');
        $sql = 'SELECT l.id, l.name, l.group_id, l.opening_balance, l.opening_side, g.name AS group_name, g.nature, g.statement, g.system_code, g.affects_gross,
                       COALESCE(SUM(e.debit), 0) AS period_debit, COALESCE(SUM(e.credit), 0) AS period_credit
                FROM fin_ledgers l
                INNER JOIN fin_groups g ON g.id = l.group_id
                LEFT JOIN fin_gl_entries e ON e.ledger_id = l.id AND e.company_id = l.company_id AND e.entry_date >= ? AND e.entry_date <= ?' . $branchSql['sql'] . '
                WHERE l.company_id = ?';
        $types = 'ss' . $branchSql['types'] . 'i';
        $params = array_merge(array($from, $to), $branchSql['params'], array($companyId));
        if ($statement !== '') {
            $sql .= ' AND g.statement = ?';
            $types .= 's';
            $params[] = $statement;
        }
        $sql .= ' GROUP BY l.id, l.name, l.group_id, l.opening_balance, l.opening_side, g.name, g.nature, g.statement, g.system_code, g.affects_gross
                  ORDER BY g.sort_order ASC, l.name ASC';
        $rows = $this->store->all($sql, $types, $params);
        foreach ($rows as $i => $row) {
            $opening = Money::norm($row['opening_balance']);
            $rows[$i]['open_debit'] = (string) $row['opening_side'] === 'debit' ? $opening : '0.00';
            $rows[$i]['open_credit'] = (string) $row['opening_side'] === 'credit' ? $opening : '0.00';
            $rows[$i]['period_debit'] = Money::norm($row['period_debit']);
            $rows[$i]['period_credit'] = Money::norm($row['period_credit']);
            $rows[$i]['affects_gross'] = (int) $row['affects_gross'];
        }
        return $rows;
    }

    protected function netSides(array $row)
    {
        $dr = Money::add($row['open_debit'], $row['period_debit']);
        $cr = Money::add($row['open_credit'], $row['period_credit']);
        if (Money::cmp($dr, $cr) >= 0) {
            return array('debit' => Money::sub($dr, $cr), 'credit' => '0.00');
        }
        return array('debit' => '0.00', 'credit' => Money::sub($cr, $dr));
    }

    protected function cashOpening(array $context)
    {
        $rows = $this->store->all(
            'SELECT l.opening_balance, l.opening_side FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id
             WHERE l.company_id = ? AND g.system_code IN (\'CASH_IN_HAND\', \'BANK_ACCOUNTS\')',
            'i',
            array((int) $context['company_id'])
        );
        $net = '0.00';
        foreach ($rows as $row) {
            $amount = Money::norm($row['opening_balance']);
            $net = (string) $row['opening_side'] === 'credit' ? Money::sub($net, $amount) : Money::add($net, $amount);
        }
        return $net;
    }

    protected function branchSql(array $context, $column)
    {
        $active = trim((string) ($context['active_branch_id'] ?? ''));
        if ($active !== '') {
            return array('sql' => ' AND ' . $column . ' = ?', 'types' => 's', 'params' => array($active));
        }
        if ((string) ($context['branch_scope'] ?? 'all') !== 'all') {
            $allowed = isset($context['authorized_branches'][0]) ? (string) $context['authorized_branches'][0] : '';
            return array('sql' => ' AND ' . $column . ' = ?', 'types' => 's', 'params' => array($allowed));
        }
        return array('sql' => '', 'types' => '', 'params' => array());
    }
}
