<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;

class BankingApiController extends FinanceBaseController
{
    public function accounts()
    {
        try {
            $context = $this->requireModule('finance');
            $rows = (new FinanceStore())->all(
                'SELECT l.* FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id
                 WHERE l.company_id = ? AND g.system_code IN (\'BANK_ACCOUNTS\', \'CASH_IN_HAND\') AND l.status = ?
                 ORDER BY l.name ASC',
                'is',
                array((int) $context['company_id'], 'active')
            );
            return $this->ok($rows);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function importStatement()
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'finance.write');
            $input = $this->input();
            $ledgerId = (int) ($input['ledger_id'] ?? 0);
            $lines = isset($input['lines']) && is_array($input['lines']) ? $input['lines'] : array();
            if ($ledgerId <= 0 || !$lines) {
                throw new FinanceException('Choose a bank ledger and at least one statement line.');
            }
            $store = new FinanceStore();
            $now = $store->now();
            $count = 0;
            foreach ($lines as $line) {
                $amount = Money::norm($line['amount'] ?? '0');
                if (Money::isZero($amount)) {
                    continue;
                }
                $store->exec(
                    'INSERT INTO fin_bank_lines (company_id, branch_id, ledger_id, line_date, description, amount, direction, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'isissssss',
                    array(
                        (int) $context['company_id'],
                        (string) ($context['active_branch_id'] ?? ''),
                        $ledgerId,
                        (string) ($line['date'] ?? date('Y-m-d')),
                        substr((string) ($line['description'] ?? ''), 0, 255),
                        $amount,
                        (string) ($line['direction'] ?? 'in') === 'out' ? 'out' : 'in',
                        'unmatched',
                        $now,
                    )
                );
                $count++;
            }
            return $this->ok(array('imported' => $count), 'Statement lines stored.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function reconcile()
    {
        try {
            $context = $this->requireModule('finance');
            $store = new FinanceStore();
            $lines = $store->all(
                'SELECT * FROM fin_bank_lines WHERE company_id = ? AND status = ? ORDER BY line_date ASC',
                'is',
                array((int) $context['company_id'], 'unmatched')
            );
            $matched = 0;
            foreach ($lines as $line) {
                $voucher = $store->one(
                    'SELECT e.voucher_id FROM fin_gl_entries e
                     WHERE e.company_id = ? AND e.ledger_id = ? AND e.entry_date = ? AND (e.debit = ? OR e.credit = ?)
                     LIMIT 1',
                    'iisss',
                    array((int) $context['company_id'], (int) $line['ledger_id'], (string) $line['line_date'], (string) $line['amount'], (string) $line['amount'])
                );
                if (!$voucher) {
                    continue;
                }
                $store->exec(
                    'UPDATE fin_bank_lines SET status = ?, matched_voucher_id = ? WHERE id = ?',
                    'sii',
                    array('matched', (int) $voucher['voucher_id'], (int) $line['id'])
                );
                $matched++;
            }
            return $this->ok(array('matched' => $matched, 'open' => count($lines) - $matched));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
